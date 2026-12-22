<?php

namespace App\Presence\Domain\Entity;

use App\Circuit\Domain\Model\CircuitSujet;
use App\Fichier\Domain\Entity\Fichier;
use App\Organisation\Domain\Entity\Agent;
use App\Presence\Domain\Circuit\AbsenceCircuit;
use App\Presence\Domain\Enum\StatutAbsence;
use App\Presence\Domain\Enum\TypeAbsence;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Trait\CommonFieldsTrait;
use Doctrine\ORM\Mapping as ORM;

/**
 * Demande de congé, permission ou arrêt de travail. Elle ne se supprime jamais : elle s'annule ou se refuse.
 */
#[ORM\Entity]
#[ORM\Table(name: 'absence')]
#[ORM\HasLifecycleCallbacks]
class Absence implements CircuitSujet
{
    use CommonFieldsTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Agent $agent;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Utilisateur $createur;

    #[ORM\Column(length: 20, enumType: TypeAbsence::class)]
    private TypeAbsence $type;

    #[ORM\Column(length: 20, enumType: StatutAbsence::class)]
    private StatutAbsence $statut = StatutAbsence::SOUMISE;

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $dateDebut;

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $dateFin;

    /** Jours ouvrés couverts par la demande. */
    #[ORM\Column]
    private int $nbJours;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $motif;

    /** Justificatif (arrêt de travail…) : accès restreint. */
    #[ORM\ManyToOne]
    private ?Fichier $justificatif;

    #[ORM\Column(nullable: true)]
    private ?bool $avisFavorable = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $avisCommentaire = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $motifFin = null;

    public function __construct(Agent $agent, Utilisateur $createur, TypeAbsence $type, \DateTimeImmutable $dateDebut, \DateTimeImmutable $dateFin, int $nbJours, ?string $motif, ?Fichier $justificatif)
    {
        $this->agent = $agent;
        $this->createur = $createur;
        $this->type = $type;
        $this->dateDebut = $dateDebut;
        $this->dateFin = $dateFin;
        $this->nbJours = $nbJours;
        $this->motif = $motif;
        $this->justificatif = $justificatif;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAgent(): Agent
    {
        return $this->agent;
    }

    public function getType(): TypeAbsence
    {
        return $this->type;
    }

    public function getStatut(): StatutAbsence
    {
        return $this->statut;
    }

    public function getDateDebut(): \DateTimeImmutable
    {
        return $this->dateDebut;
    }

    public function getDateFin(): \DateTimeImmutable
    {
        return $this->dateFin;
    }

    public function getNbJours(): int
    {
        return $this->nbJours;
    }

    public function getMotif(): ?string
    {
        return $this->motif;
    }

    public function getJustificatif(): ?Fichier
    {
        return $this->justificatif;
    }

    public function getAvisFavorable(): ?bool
    {
        return $this->avisFavorable;
    }

    public function getAvisCommentaire(): ?string
    {
        return $this->avisCommentaire;
    }

    public function getMotifFin(): ?string
    {
        return $this->motifFin;
    }

    public function donnerAvis(bool $favorable, ?string $commentaire): void
    {
        $this->avisFavorable = $favorable;
        $this->avisCommentaire = $commentaire;
    }

    public function noterMotif(?string $motif): void
    {
        $this->motifFin = $motif;
    }

    // --- CircuitSujet ---

    public function codeCircuit(): string
    {
        return AbsenceCircuit::CODE;
    }

    public function getEtape(): string
    {
        return $this->statut->value;
    }

    public function changerEtape(string $etape): void
    {
        $this->statut = StatutAbsence::from($etape);
    }

    public function getCreateur(): Utilisateur
    {
        return $this->createur;
    }
}
