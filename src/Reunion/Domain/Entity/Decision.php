<?php

namespace App\Reunion\Domain\Entity;

use App\Organisation\Domain\Entity\Agent;
use App\Reunion\Domain\Enum\StatutDecision;
use Doctrine\ORM\Mapping as ORM;

/**
 * Décision prise en réunion : un responsable, une échéance, un état d'avancement.
 */
#[ORM\Entity]
#[ORM\Table(name: 'decision')]
class Decision
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'decisions')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Reunion $reunion;

    #[ORM\Column(type: 'text')]
    private string $libelle;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Agent $responsable;

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $echeance;

    #[ORM\Column(length: 20, enumType: StatutDecision::class)]
    private StatutDecision $statut = StatutDecision::A_FAIRE;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $realiseeAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $retardSignaleAt = null;

    public function __construct(Reunion $reunion, string $libelle, Agent $responsable, \DateTimeImmutable $echeance)
    {
        $this->reunion = $reunion;
        $this->libelle = $libelle;
        $this->responsable = $responsable;
        $this->echeance = $echeance;
    }

    public function avancer(StatutDecision $statut, \DateTimeImmutable $maintenant): void
    {
        $this->statut = $statut;
        $this->realiseeAt = $statut === StatutDecision::REALISEE ? $maintenant : null;
    }

    public function estEnRetard(\DateTimeImmutable $aujourdhui): bool
    {
        return $this->statut !== StatutDecision::REALISEE && $this->echeance < $aujourdhui->setTime(0, 0);
    }

    public function signalerRetard(\DateTimeImmutable $maintenant): void
    {
        $this->retardSignaleAt = $maintenant;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReunion(): Reunion
    {
        return $this->reunion;
    }

    public function getLibelle(): string
    {
        return $this->libelle;
    }

    public function getResponsable(): Agent
    {
        return $this->responsable;
    }

    public function getEcheance(): \DateTimeImmutable
    {
        return $this->echeance;
    }

    public function getStatut(): StatutDecision
    {
        return $this->statut;
    }

    public function getRealiseeAt(): ?\DateTimeImmutable
    {
        return $this->realiseeAt;
    }

    public function getRetardSignaleAt(): ?\DateTimeImmutable
    {
        return $this->retardSignaleAt;
    }
}
