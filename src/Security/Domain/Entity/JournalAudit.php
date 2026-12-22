<?php

namespace App\Security\Domain\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Ligne du journal d'audit : écrite une fois, jamais modifiée ni effacée.
 */
#[ORM\Entity]
#[ORM\Table(name: 'journal_audit')]
#[ORM\Index(name: 'idx_audit_date', columns: ['survenu_at'])]
#[ORM\Index(name: 'idx_audit_objet', columns: ['objet_type', 'objet_ref'])]
class JournalAudit
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $survenuAt;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $utilisateur;

    #[ORM\Column(length: 120)]
    private string $action;

    #[ORM\Column(length: 80, nullable: true)]
    private ?string $objetType;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $objetRef;

    #[ORM\Column(length: 45, nullable: true)]
    private ?string $adresseIp;

    /** @var array<string, mixed> */
    #[ORM\Column(type: 'json')]
    private array $details;

    /**
     * @param array<string, mixed> $details
     */
    public function __construct(?string $utilisateur, string $action, ?string $objetType, ?string $objetRef, ?string $adresseIp, array $details = [])
    {
        $this->survenuAt = new \DateTimeImmutable();
        $this->utilisateur = $utilisateur;
        $this->action = $action;
        $this->objetType = $objetType;
        $this->objetRef = $objetRef;
        $this->adresseIp = $adresseIp;
        $this->details = $details;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSurvenuAt(): \DateTimeImmutable
    {
        return $this->survenuAt;
    }

    public function getUtilisateur(): ?string
    {
        return $this->utilisateur;
    }

    public function getAction(): string
    {
        return $this->action;
    }

    public function getObjetType(): ?string
    {
        return $this->objetType;
    }

    public function getObjetRef(): ?string
    {
        return $this->objetRef;
    }

    public function getAdresseIp(): ?string
    {
        return $this->adresseIp;
    }

    /**
     * @return array<string, mixed>
     */
    public function getDetails(): array
    {
        return $this->details;
    }
}
