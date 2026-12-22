<?php

namespace App\Guichet\Domain\Entity;

use App\Guichet\Domain\Enum\AuteurEchange;
use App\Shared\Domain\Trait\CommonFieldsTrait;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Message échangé entre le demandeur (par le suivi public) et le secrétariat, à propos d'une demande.
 */
#[ORM\Entity]
#[ORM\Table(name: 'guichet_echange')]
#[ORM\Index(columns: ['demande_id', 'created_at'])]
#[ORM\HasLifecycleCallbacks]
class Echange
{
    use CommonFieldsTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Demande $demande;

    #[ORM\Column(length: 10, enumType: AuteurEchange::class)]
    private AuteurEchange $auteur;

    /** Nom de l'agent, réservé aux agents : le public voit seulement « PNSM ». */
    #[ORM\Column(length: 160, nullable: true)]
    private ?string $agent;

    #[ORM\Column(type: Types::TEXT)]
    private string $contenu;

    public function __construct(Demande $demande, AuteurEchange $auteur, string $contenu, ?string $agent = null)
    {
        $this->demande = $demande;
        $this->auteur = $auteur;
        $this->contenu = $contenu;
        $this->agent = $agent;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAuteur(): AuteurEchange
    {
        return $this->auteur;
    }

    public function getAgent(): ?string
    {
        return $this->agent;
    }

    public function getContenu(): string
    {
        return $this->contenu;
    }
}
