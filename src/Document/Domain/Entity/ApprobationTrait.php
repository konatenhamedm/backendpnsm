<?php

namespace App\Document\Domain\Entity;

use App\Document\Domain\Enum\StatutApprobation;
use App\Security\Domain\Entity\Utilisateur;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Champs et méthodes communs aux pièces à viser puis signer (attestation, bon de commande).
 */
trait ApprobationTrait
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 40, unique: true)]
    private string $reference;

    #[ORM\Column(length: 20, enumType: StatutApprobation::class)]
    private StatutApprobation $statut = StatutApprobation::BROUILLON;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Utilisateur $createur;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Utilisateur $signePar = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $signeAt = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $codeVerification = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $motifRejet = null;

    public function signer(Utilisateur $signataire): void
    {
        $this->signePar = $signataire;
        $this->signeAt = new \DateTimeImmutable();
        $this->codeVerification = strtoupper(bin2hex(random_bytes(6)));
    }

    public function noterRejet(?string $motif): void
    {
        $this->motifRejet = $motif;
    }

    public function getEtape(): string
    {
        return $this->statut->value;
    }

    public function changerEtape(string $etape): void
    {
        $this->statut = StatutApprobation::from($etape);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getStatut(): StatutApprobation
    {
        return $this->statut;
    }

    public function getCreateur(): Utilisateur
    {
        return $this->createur;
    }

    public function getSignePar(): ?Utilisateur
    {
        return $this->signePar;
    }

    public function getSigneAt(): ?\DateTimeImmutable
    {
        return $this->signeAt;
    }

    public function getCodeVerification(): ?string
    {
        return $this->codeVerification;
    }

    public function getMotifRejet(): ?string
    {
        return $this->motifRejet;
    }
}
