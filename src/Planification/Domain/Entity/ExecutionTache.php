<?php

namespace App\Planification\Domain\Entity;

use App\Planification\Domain\Enum\StatutExecution;
use Doctrine\ORM\Mapping as ORM;

/**
 * Journal des exécutions : chaque passage d'une tâche, réussi ou non, y laisse une ligne.
 */
#[ORM\Entity]
#[ORM\Table(name: 'execution_tache')]
#[ORM\Index(columns: ['code', 'debut_at'])]
class ExecutionTache
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 60)]
    private string $code;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $debutAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $finAt = null;

    #[ORM\Column(length: 10, enumType: StatutExecution::class)]
    private StatutExecution $statut = StatutExecution::SUCCES;

    #[ORM\Column]
    private int $traites = 0;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $message = null;

    #[ORM\Column]
    private bool $manuelle;

    public function __construct(string $code, bool $manuelle)
    {
        $this->code = $code;
        $this->manuelle = $manuelle;
        $this->debutAt = new \DateTimeImmutable();
    }

    public function terminer(int $traites): void
    {
        $this->traites = $traites;
        $this->finAt = new \DateTimeImmutable();
    }

    public function echouer(string $message): void
    {
        $this->statut = StatutExecution::ECHEC;
        $this->message = $message;
        $this->finAt = new \DateTimeImmutable();
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getDebutAt(): \DateTimeImmutable
    {
        return $this->debutAt;
    }

    public function getFinAt(): ?\DateTimeImmutable
    {
        return $this->finAt;
    }

    public function getStatut(): StatutExecution
    {
        return $this->statut;
    }

    public function getTraites(): int
    {
        return $this->traites;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function isManuelle(): bool
    {
        return $this->manuelle;
    }
}
