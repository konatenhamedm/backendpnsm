<?php

namespace App\Rapport\Domain\Entity;

use App\Security\Domain\Entity\Utilisateur;
use Doctrine\ORM\Mapping as ORM;

/**
 * Photographie du contenu à chaque remise du rapport (soumission, consolidation).
 */
#[ORM\Entity]
#[ORM\Table(name: 'rapport_version')]
#[ORM\UniqueConstraint(columns: ['rapport_id', 'numero'])]
class RapportVersion
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'versions')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Rapport $rapport;

    #[ORM\Column]
    private int $numero;

    /** @var array<string, string> */
    #[ORM\Column(type: 'json')]
    private array $contenu;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Utilisateur $auteur;

    #[ORM\Column(length: 30)]
    private string $action;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $creeAt;

    /**
     * @param array<string, string> $contenu
     */
    public function __construct(Rapport $rapport, int $numero, array $contenu, Utilisateur $auteur, string $action, \DateTimeImmutable $creeAt)
    {
        $this->rapport = $rapport;
        $this->numero = $numero;
        $this->contenu = $contenu;
        $this->auteur = $auteur;
        $this->action = $action;
        $this->creeAt = $creeAt;
    }

    public function getNumero(): int
    {
        return $this->numero;
    }

    /** @return array<string, string> */
    public function getContenu(): array
    {
        return $this->contenu;
    }

    public function getAuteur(): Utilisateur
    {
        return $this->auteur;
    }

    public function getAction(): string
    {
        return $this->action;
    }

    public function getCreeAt(): \DateTimeImmutable
    {
        return $this->creeAt;
    }
}
