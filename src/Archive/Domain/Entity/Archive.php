<?php

namespace App\Archive\Domain\Entity;

use App\Archive\Domain\Circuit\ArchiveCircuit;
use App\Archive\Domain\Enum\AccesArchive;
use App\Archive\Domain\Enum\StatutArchive;
use App\Archive\Domain\Enum\TypeDossier;
use App\Circuit\Domain\Model\CircuitSujet;
use App\Fichier\Domain\Entity\Fichier;
use App\Organisation\Domain\Entity\Unite;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Trait\CommonFieldsTrait;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Dossier clôturé versé aux archives, ou lot papier numérisé. Archiver ne supprime rien : la référence et l'historique restent.
 */
#[ORM\Entity]
#[ORM\Table(name: 'archive')]
#[ORM\Index(columns: ['statut'])]
#[ORM\UniqueConstraint(columns: ['type_dossier', 'source_id'])]
#[ORM\HasLifecycleCallbacks]
class Archive implements CircuitSujet
{
    use CommonFieldsTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 40, unique: true)]
    private string $reference;

    #[ORM\Column(length: 20, enumType: TypeDossier::class)]
    private TypeDossier $typeDossier;

    /** Identifiant du dossier d'origine (null pour un lot papier). */
    #[ORM\Column(nullable: true)]
    private ?int $sourceId;

    #[ORM\Column(length: 40, nullable: true)]
    private ?string $sourceReference;

    #[ORM\Column(length: 255)]
    private string $titre;

    /** Texte du dossier, cherché en plein texte. */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $contenu;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $lot;

    #[ORM\Column(length: 20, enumType: StatutArchive::class)]
    private StatutArchive $statut = StatutArchive::A_CLASSER;

    #[ORM\Column(length: 20, enumType: AccesArchive::class)]
    private AccesArchive $acces = AccesArchive::LIBRE;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Rubrique $rubrique = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Unite $uniteOrigine;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Fichier $fichier;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $verseLe;

    #[ORM\Column(nullable: true)]
    private ?int $dureeAns = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $echeance = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $motifDecision = null;

    public function __construct(string $reference, TypeDossier $typeDossier, ?int $sourceId, ?string $sourceReference, string $titre, ?string $contenu, ?string $lot, ?Unite $uniteOrigine, ?Fichier $fichier)
    {
        $this->reference = $reference;
        $this->typeDossier = $typeDossier;
        $this->sourceId = $sourceId;
        $this->sourceReference = $sourceReference;
        $this->titre = $titre;
        $this->contenu = $contenu;
        $this->lot = $lot;
        $this->uniteOrigine = $uniteOrigine;
        $this->fichier = $fichier;
        $this->verseLe = new \DateTimeImmutable('today');
    }

    /** Classe l'archive (ou modifie son classement) : la durée vient de la rubrique sauf indication contraire. */
    public function classer(Rubrique $rubrique, ?int $dureeAns, AccesArchive $acces): void
    {
        $this->rubrique = $rubrique;
        $this->acces = $acces;
        $this->dureeAns = $dureeAns ?? $rubrique->getDureeAns();
        $this->echeance = $this->dureeAns !== null ? $this->verseLe->modify(sprintf('+%d years', $this->dureeAns)) : null;
    }

    public function noterDecision(?string $motif): void
    {
        $this->motifDecision = $motif;
    }

    public function echeanceDepassee(\DateTimeImmutable $jour): bool
    {
        return $this->statut === StatutArchive::CLASSEE && $this->echeance !== null && $this->echeance <= $jour;
    }

    // --- CircuitSujet ---
    public function codeCircuit(): string
    {
        return ArchiveCircuit::CODE;
    }

    public function getEtape(): string
    {
        return $this->statut->value;
    }

    public function changerEtape(string $etape): void
    {
        $this->statut = StatutArchive::from($etape);
    }

    public function getCreateur(): ?Utilisateur
    {
        return null;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getTypeDossier(): TypeDossier
    {
        return $this->typeDossier;
    }

    public function getSourceId(): ?int
    {
        return $this->sourceId;
    }

    public function getSourceReference(): ?string
    {
        return $this->sourceReference;
    }

    public function getTitre(): string
    {
        return $this->titre;
    }

    public function getLot(): ?string
    {
        return $this->lot;
    }

    public function getStatut(): StatutArchive
    {
        return $this->statut;
    }

    public function getAcces(): AccesArchive
    {
        return $this->acces;
    }

    public function getRubrique(): ?Rubrique
    {
        return $this->rubrique;
    }

    public function getUniteOrigine(): ?Unite
    {
        return $this->uniteOrigine;
    }

    public function getFichier(): ?Fichier
    {
        return $this->fichier;
    }

    public function getVerseLe(): \DateTimeImmutable
    {
        return $this->verseLe;
    }

    public function getDureeAns(): ?int
    {
        return $this->dureeAns;
    }

    public function getEcheance(): ?\DateTimeImmutable
    {
        return $this->echeance;
    }

    public function getMotifDecision(): ?string
    {
        return $this->motifDecision;
    }
}
