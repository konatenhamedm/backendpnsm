<?php

namespace App\Presence\Domain\Entity;

use App\Organisation\Domain\Entity\Agent;
use App\Presence\Domain\Enum\ModePointage;
use App\Presence\Domain\Enum\SourcePointage;
use Doctrine\ORM\Mapping as ORM;

/**
 * Pointage d'un agent pour un jour : heure d'arrivée, puis heure de départ.
 */
#[ORM\Entity]
#[ORM\Table(name: 'pointage')]
#[ORM\UniqueConstraint(columns: ['agent_id', 'jour'])]
class Pointage
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Agent $agent;

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $jour;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $arriveeAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $departAt = null;

    #[ORM\Column(length: 15, enumType: ModePointage::class)]
    private ModePointage $mode;

    #[ORM\Column(length: 15, enumType: SourcePointage::class)]
    private SourcePointage $source;

    public function __construct(Agent $agent, \DateTimeImmutable $arriveeAt, ModePointage $mode, SourcePointage $source)
    {
        $this->agent = $agent;
        $this->jour = $arriveeAt->setTime(0, 0);
        $this->arriveeAt = $arriveeAt;
        $this->mode = $mode;
        $this->source = $source;
    }

    public function getAgent(): Agent
    {
        return $this->agent;
    }

    public function getJour(): \DateTimeImmutable
    {
        return $this->jour;
    }

    public function getArriveeAt(): \DateTimeImmutable
    {
        return $this->arriveeAt;
    }

    public function getDepartAt(): ?\DateTimeImmutable
    {
        return $this->departAt;
    }

    public function getMode(): ModePointage
    {
        return $this->mode;
    }

    public function getSource(): SourcePointage
    {
        return $this->source;
    }

    public function partir(\DateTimeImmutable $heure): void
    {
        $this->departAt = $heure;
    }
}
