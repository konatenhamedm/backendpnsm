<?php

namespace App\Reunion\Domain\Entity;

use App\Organisation\Domain\Entity\Agent;
use Doctrine\ORM\Mapping as ORM;

/**
 * Agent convoqué à une réunion.
 */
#[ORM\Entity]
#[ORM\Table(name: 'reunion_participant')]
#[ORM\UniqueConstraint(columns: ['reunion_id', 'agent_id'])]
class ReunionParticipant
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'participants')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Reunion $reunion;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Agent $agent;

    public function __construct(Reunion $reunion, Agent $agent)
    {
        $this->reunion = $reunion;
        $this->agent = $agent;
    }

    public function getAgent(): Agent
    {
        return $this->agent;
    }
}
