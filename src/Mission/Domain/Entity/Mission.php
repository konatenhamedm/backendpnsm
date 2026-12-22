<?php

namespace App\Mission\Domain\Entity;

use App\Circuit\Domain\Model\CircuitSujet;
use App\Mission\Domain\Circuit\MissionCircuit;
use App\Mission\Domain\Enum\StatutMission;
use App\Mission\Domain\Enum\TypeMission;
use App\Organisation\Domain\Entity\Agent;
use App\Organisation\Domain\Entity\Unite;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Trait\CommonFieldsTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Mission, atelier, formation… Demande, ordre de mission signé, équipe et rapport.
 * Elle ne se supprime jamais : elle s'annule, avec un motif.
 */
#[ORM\Entity]
#[ORM\Table(name: 'mission')]
#[ORM\Index(columns: ['statut'])]
#[ORM\HasLifecycleCallbacks]
class Mission implements CircuitSujet
{
    use CommonFieldsTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 30, unique: true)]
    private string $reference;

    #[ORM\Column(length: 20, enumType: StatutMission::class)]
    private StatutMission $statut = StatutMission::BROUILLON;

    #[ORM\Column(length: 30, enumType: TypeMission::class)]
    private TypeMission $type;

    #[ORM\Column(length: 255)]
    private string $objet;

    #[ORM\Column(length: 255)]
    private string $lieu;

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $dateDebut;

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $dateFin;

    #[ORM\Column(length: 160, nullable: true)]
    private ?string $organisateur;

    #[ORM\Column(length: 160, nullable: true)]
    private ?string $financeur;

    /** Code d'une valeur du référentiel « piliers stratégiques ». */
    #[ORM\Column(length: 60, nullable: true)]
    private ?string $pilier = null;

    #[ORM\Column(length: 160, nullable: true)]
    private ?string $vehicule;

    /** Budget prévisionnel en FCFA. */
    #[ORM\Column(nullable: true)]
    private ?int $budget;

    /** Pôle demandeur : c'est son responsable qui valide. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Unite $unite;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Utilisateur $createur;

    /** @var Collection<int, MissionMembre> */
    #[ORM\OneToMany(mappedBy: 'mission', targetEntity: MissionMembre::class, cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private Collection $membres;

    /** @var Collection<int, MissionPiece> */
    #[ORM\OneToMany(mappedBy: 'mission', targetEntity: MissionPiece::class, cascade: ['persist'])]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private Collection $pieces;

    #[ORM\ManyToOne]
    private ?Utilisateur $signePar = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $signeAt = null;

    /** Code imprimé en QR code sur l'ordre de mission signé. */
    #[ORM\Column(length: 16, nullable: true)]
    private ?string $codeVerification = null;

    /** Date limite du rapport : 5 jours ouvrés après la fin de la mission. */
    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $rapportEcheance = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $rapportCorps = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $rapportDeposeAt = null;

    /** Jour où le retard du rapport a été signalé au responsable de pôle (une seule fois). */
    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $retardSignaleAt = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $motifFin = null;

    public function __construct(string $reference, Unite $unite, Utilisateur $createur)
    {
        $this->reference = $reference;
        $this->unite = $unite;
        $this->createur = $createur;
        $this->membres = new ArrayCollection();
        $this->pieces = new ArrayCollection();
    }

    public function decrire(TypeMission $type, string $objet, string $lieu, \DateTimeImmutable $debut, \DateTimeImmutable $fin, ?string $organisateur, ?string $financeur, ?string $vehicule, ?int $budget, ?string $pilier = null): static
    {
        $this->type = $type;
        $this->objet = $objet;
        $this->lieu = $lieu;
        $this->dateDebut = $debut;
        $this->dateFin = $fin;
        $this->organisateur = $organisateur;
        $this->financeur = $financeur;
        $this->vehicule = $vehicule;
        $this->budget = $budget;
        $this->pilier = $pilier;

        return $this;
    }

    /**
     * Remplace l'équipe : $equipe = liste de [agent, qualité, chef].
     *
     * @param list<array{0: Agent, 1: string, 2: bool}> $equipe
     */
    public function composerEquipe(array $equipe): void
    {
        $this->membres->clear();
        foreach ($equipe as [$agent, $qualite, $chef]) {
            $this->membres->add(new MissionMembre($this, $agent, $qualite, $chef));
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getStatut(): StatutMission
    {
        return $this->statut;
    }

    public function getType(): TypeMission
    {
        return $this->type;
    }

    public function getObjet(): string
    {
        return $this->objet;
    }

    public function getLieu(): string
    {
        return $this->lieu;
    }

    public function getDateDebut(): \DateTimeImmutable
    {
        return $this->dateDebut;
    }

    public function getDateFin(): \DateTimeImmutable
    {
        return $this->dateFin;
    }

    public function getOrganisateur(): ?string
    {
        return $this->organisateur;
    }

    public function getPilier(): ?string
    {
        return $this->pilier;
    }

    public function getFinanceur(): ?string
    {
        return $this->financeur;
    }

    public function getVehicule(): ?string
    {
        return $this->vehicule;
    }

    public function getBudget(): ?int
    {
        return $this->budget;
    }

    public function getUnite(): Unite
    {
        return $this->unite;
    }

    public function getCreateur(): Utilisateur
    {
        return $this->createur;
    }

    /**
     * @return Collection<int, MissionMembre>
     */
    public function getMembres(): Collection
    {
        return $this->membres;
    }

    /**
     * @return Collection<int, MissionPiece>
     */
    public function getPieces(): Collection
    {
        return $this->pieces;
    }

    public function getChef(): ?MissionMembre
    {
        foreach ($this->membres as $membre) {
            if ($membre->isChef()) {
                return $membre;
            }
        }

        return null;
    }

    public function aPourMembre(?int $agentId): bool
    {
        foreach ($this->membres as $membre) {
            if ($agentId !== null && $membre->getAgent()->getId() === $agentId) {
                return true;
            }
        }

        return false;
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

    public function getRapportEcheance(): ?\DateTimeImmutable
    {
        return $this->rapportEcheance;
    }

    public function getRapportCorps(): ?string
    {
        return $this->rapportCorps;
    }

    public function getRapportDeposeAt(): ?\DateTimeImmutable
    {
        return $this->rapportDeposeAt;
    }

    public function getRetardSignaleAt(): ?\DateTimeImmutable
    {
        return $this->retardSignaleAt;
    }

    public function getMotifFin(): ?string
    {
        return $this->motifFin;
    }

    public function signer(Utilisateur $signataire, \DateTimeImmutable $rapportEcheance): void
    {
        $this->signePar = $signataire;
        $this->signeAt = new \DateTimeImmutable();
        $this->codeVerification = strtoupper(bin2hex(random_bytes(6)));
        $this->rapportEcheance = $rapportEcheance;
    }

    public function deposerRapport(string $corps): void
    {
        $this->rapportCorps = $corps;
        $this->rapportDeposeAt = new \DateTimeImmutable();
    }

    public function renvoyerRapport(): void
    {
        $this->rapportDeposeAt = null;
    }

    public function signalerRetard(): void
    {
        $this->retardSignaleAt ??= new \DateTimeImmutable();
    }

    public function noterMotif(?string $motif): void
    {
        $this->motifFin = $motif;
    }

    public function ajouterPiece(MissionPiece $piece): void
    {
        $this->pieces->add($piece);
    }

    // --- CircuitSujet ---

    public function codeCircuit(): string
    {
        return MissionCircuit::CODE;
    }

    public function getEtape(): string
    {
        return $this->statut->value;
    }

    public function changerEtape(string $etape): void
    {
        $this->statut = StatutMission::from($etape);
    }
}
