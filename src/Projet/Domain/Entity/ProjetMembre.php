<?php

namespace App\Projet\Domain\Entity;

use App\Organisation\Domain\Entity\Agent;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'projet_membre')]
#[ORM\UniqueConstraint(columns: ['projet_id', 'agent_id'])]
class ProjetMembre
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'membres')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Projet $projet;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Agent $agent;

    public function __construct(Projet $projet, Agent $agent)
    {
        $this->projet = $projet;
        $this->agent = $agent;
    }

    public function getAgent(): Agent
    {
        return $this->agent;
    }
}
