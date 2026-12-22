<?php

namespace App\Mission\Domain\Entity;

use App\Organisation\Domain\Entity\Agent;
use Doctrine\ORM\Mapping as ORM;

/**
 * Membre de l'équipe d'une mission, avec sa qualité sur l'ordre de mission. Le chef de mission rend le rapport.
 */
#[ORM\Entity]
#[ORM\Table(name: 'mission_membre')]
class MissionMembre
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'membres')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Mission $mission;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Agent $agent;

    #[ORM\Column(length: 80)]
    private string $qualite;

    #[ORM\Column]
    private bool $chef;

    public function __construct(Mission $mission, Agent $agent, string $qualite, bool $chef)
    {
        $this->mission = $mission;
        $this->agent = $agent;
        $this->qualite = $qualite;
        $this->chef = $chef;
    }

    public function getAgent(): Agent
    {
        return $this->agent;
    }

    public function getQualite(): string
    {
        return $this->qualite;
    }

    public function isChef(): bool
    {
        return $this->chef;
    }
}
