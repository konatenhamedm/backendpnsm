<?php

namespace App\Courrier\Domain\Entity;

use App\Circuit\Domain\Model\CircuitSujet;
use App\Courrier\Domain\Circuit\CourrierArriveeCircuit;
use App\Courrier\Domain\Circuit\CourrierDepartCircuit;
use App\Courrier\Domain\Enum\MentionImputation;
use App\Courrier\Domain\Enum\PrioriteCourrier;
use App\Courrier\Domain\Enum\SensCourrier;
use App\Courrier\Domain\Enum\SourceCourrier;
use App\Courrier\Domain\Enum\StatutCourrier;
use App\Courrier\Domain\Enum\TypeCourrier;
use App\Fichier\Domain\Entity\Fichier;
use App\Organisation\Domain\Entity\Unite;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Trait\CommonFieldsTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Courrier arrivé ou départ. Il ne se supprime jamais : il s'annule, avec un motif.
 */
#[ORM\Entity]
#[ORM\Table(name: 'courrier')]
#[ORM\Index(columns: ['statut'])]
#[ORM\HasLifecycleCallbacks]
class Courrier implements CircuitSujet
{
    use CommonFieldsTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 30, unique: true)]
    private string $reference;

    #[ORM\Column(length: 10, enumType: SensCourrier::class)]
    private SensCourrier $sens;

    #[ORM\Column(length: 20, enumType: StatutCourrier::class)]
    private StatutCourrier $statut;

    #[ORM\Column(length: 30, enumType: TypeCourrier::class)]
    private TypeCourrier $type;

    #[ORM\Column(length: 20, nullable: true, enumType: SourceCourrier::class)]
    private ?SourceCourrier $source;

    #[ORM\Column(length: 20, enumType: PrioriteCourrier::class)]
    private PrioriteCourrier $priorite;

    #[ORM\Column]
    private bool $confidentiel;

    #[ORM\Column(type: Types::TEXT)]
    private string $objet;

    /** Expéditeur (arrivée) ou destinataire (départ). */
    #[ORM\Column(type: Types::TEXT)]
    private string $correspondant;

    /** Destinataires d'un courrier départ (agents, pôles ou correspondants externes), dans l'ordre saisi. */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $destinataires = null;

    /** Référence d'origine de l'expéditeur, conservée à part de la nôtre. */
    #[ORM\Column(length: 100, nullable: true)]
    private ?string $referenceExterne;

    /** Date portée par le courrier lui-même (et non celle de son enregistrement). */
    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dateOrigine;

    #[ORM\Column]
    private int $nombrePieces;

    /** Réponse (arrivée) ou texte du courrier (départ). */
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $corps = null;

    #[ORM\ManyToOne]
    private ?Fichier $scan;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Utilisateur $createur;

    /** Unité du rédacteur d'un courrier départ : c'est elle que son responsable vise. */
    #[ORM\ManyToOne]
    private ?Unite $uniteEmettrice;

    #[ORM\ManyToOne(targetEntity: self::class)]
    private ?self $courrierOrigine = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $echeance = null;

    #[ORM\Column(nullable: true)]
    private ?int $delaiJours = null;

    #[ORM\ManyToOne]
    private ?Utilisateur $signePar = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $signeAt = null;

    /** Code imprimé en QR code pour vérifier l'authenticité du document signé. */
    #[ORM\Column(length: 16, nullable: true)]
    private ?string $codeVerification = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $motifFin = null;

    /** Dernière couleur d'échéance constatée par la tâche horaire (pour ne signaler un retard qu'une fois). */
    #[ORM\Column(length: 10, nullable: true)]
    private ?string $couleurSuivie = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $escaladeAt = null;

    /** @var Collection<int, Imputation> */
    #[ORM\OneToMany(mappedBy: 'courrier', targetEntity: Imputation::class, cascade: ['persist'])]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private Collection $imputations;

    private function __construct(string $reference, SensCourrier $sens, StatutCourrier $statut, TypeCourrier $type, ?SourceCourrier $source, PrioriteCourrier $priorite, bool $confidentiel, string $objet, string $correspondant, ?string $referenceExterne, ?\DateTimeImmutable $dateOrigine, int $nombrePieces, ?Fichier $scan, Utilisateur $createur, ?Unite $uniteEmettrice)
    {
        $this->reference = $reference;
        $this->sens = $sens;
        $this->statut = $statut;
        $this->type = $type;
        $this->source = $source;
        $this->priorite = $priorite;
        $this->confidentiel = $confidentiel;
        $this->objet = $objet;
        $this->correspondant = $correspondant;
        $this->referenceExterne = $referenceExterne;
        $this->dateOrigine = $dateOrigine;
        $this->nombrePieces = $nombrePieces;
        $this->scan = $scan;
        $this->createur = $createur;
        $this->uniteEmettrice = $uniteEmettrice;
        $this->imputations = new ArrayCollection();
    }

    public static function arrive(string $reference, TypeCourrier $type, SourceCourrier $source, PrioriteCourrier $priorite, bool $confidentiel, string $objet, string $expediteur, ?string $referenceExterne, ?\DateTimeImmutable $dateOrigine, int $nombrePieces, Fichier $scan, Utilisateur $createur): self
    {
        return new self($reference, SensCourrier::ARRIVEE, StatutCourrier::ENREGISTRE, $type, $source, $priorite, $confidentiel, $objet, $expediteur, $referenceExterne, $dateOrigine, $nombrePieces, $scan, $createur, null);
    }

    public static function depart(string $reference, TypeCourrier $type, PrioriteCourrier $priorite, bool $confidentiel, string $objet, array $destinataires, ?string $corps, ?self $origine, Utilisateur $createur, ?Unite $uniteEmettrice): self
    {
        $courrier = new self($reference, SensCourrier::DEPART, StatutCourrier::BROUILLON, $type, null, $priorite, $confidentiel, $objet, implode(' ; ', $destinataires), null, null, 1, null, $createur, $uniteEmettrice);
        $courrier->destinataires = array_values($destinataires);
        $courrier->corps = $corps;
        $courrier->courrierOrigine = $origine;

        return $courrier;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getSens(): SensCourrier
    {
        return $this->sens;
    }

    public function getStatut(): StatutCourrier
    {
        return $this->statut;
    }

    public function getType(): TypeCourrier
    {
        return $this->type;
    }

    public function getSource(): ?SourceCourrier
    {
        return $this->source;
    }

    public function getPriorite(): PrioriteCourrier
    {
        return $this->priorite;
    }

    public function isConfidentiel(): bool
    {
        return $this->confidentiel;
    }

    public function getObjet(): string
    {
        return $this->objet;
    }

    public function getCorrespondant(): string
    {
        return $this->correspondant;
    }

    /**
     * @return list<string>
     */
    public function getDestinataires(): array
    {
        return $this->destinataires ?? [$this->correspondant];
    }

    public function getReferenceExterne(): ?string
    {
        return $this->referenceExterne;
    }

    public function getDateOrigine(): ?\DateTimeImmutable
    {
        return $this->dateOrigine;
    }

    public function getNombrePieces(): int
    {
        return $this->nombrePieces;
    }

    public function getCorps(): ?string
    {
        return $this->corps;
    }

    public function getScan(): ?Fichier
    {
        return $this->scan;
    }

    public function getCreateur(): Utilisateur
    {
        return $this->createur;
    }

    public function getUniteEmettrice(): ?Unite
    {
        return $this->uniteEmettrice;
    }

    public function getCourrierOrigine(): ?self
    {
        return $this->courrierOrigine;
    }

    public function getEcheance(): ?\DateTimeImmutable
    {
        return $this->echeance;
    }

    public function getDelaiJours(): ?int
    {
        return $this->delaiJours;
    }

    public function getSignePar(): ?Utilisateur
    {
        return $this->signePar;
    }

    public function getSigneAt(): ?\DateTimeImmutable
    {
        return $this->signeAt;
    }

    public function getCodeVerification(): ?string
    {
        return $this->codeVerification;
    }

    public function getMotifFin(): ?string
    {
        return $this->motifFin;
    }

    /**
     * @return Collection<int, Imputation>
     */
    public function getImputations(): Collection
    {
        return $this->imputations;
    }

    public function getPilote(): ?Imputation
    {
        foreach ($this->imputations as $imputation) {
            if ($imputation->isPilote()) {
                return $imputation;
            }
        }

        return null;
    }

    public function aLaMention(MentionImputation $mention): bool
    {
        foreach ($this->imputations as $imputation) {
            if ($imputation->aLaMention($mention)) {
                return true;
            }
        }

        return false;
    }

    public function ajouterImputation(Imputation $imputation): void
    {
        $this->imputations->add($imputation);
    }

    public function fixerEcheance(\DateTimeImmutable $echeance, int $delaiJours): void
    {
        $this->echeance = $echeance;
        $this->delaiJours = $delaiJours;
    }

    public function rediger(?string $objet, ?string $corps): void
    {
        $this->objet = $objet ?? $this->objet;
        $this->corps = $corps;
    }

    public function signer(Utilisateur $signataire): void
    {
        $this->signePar = $signataire;
        $this->signeAt = new \DateTimeImmutable();
        $this->codeVerification = strtoupper(bin2hex(random_bytes(6)));
    }

    /**
     * @return bool vrai si la couleur a changé depuis le dernier suivi
     */
    public function suivreCouleur(string $couleur): bool
    {
        $change = $this->couleurSuivie !== $couleur;
        $this->couleurSuivie = $couleur;

        return $change;
    }

    public function getEscaladeAt(): ?\DateTimeImmutable
    {
        return $this->escaladeAt;
    }

    public function escalader(): void
    {
        $this->escaladeAt ??= new \DateTimeImmutable();
    }

    public function noterMotif(?string $motif): void
    {
        $this->motifFin = $motif;
    }

    // --- CircuitSujet ---

    public function codeCircuit(): string
    {
        return $this->sens === SensCourrier::ARRIVEE ? CourrierArriveeCircuit::CODE : CourrierDepartCircuit::CODE;
    }

    public function getEtape(): string
    {
        return $this->statut->value;
    }

    public function changerEtape(string $etape): void
    {
        $this->statut = StatutCourrier::from($etape);
    }
}
