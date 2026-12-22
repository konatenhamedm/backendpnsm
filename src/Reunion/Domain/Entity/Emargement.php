<?php

namespace App\Reunion\Domain\Entity;

use App\Organisation\Domain\Entity\Agent;
use Doctrine\ORM\Mapping as ORM;

/**
 * Signature de présence : par QR code, y compris d'un participant extérieur au programme (agent null).
 */
#[ORM\Entity]
#[ORM\Table(name: 'emargement')]
class Emargement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'emargements')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Reunion $reunion;

    #[ORM\ManyToOne]
    private ?Agent $agent;

    #[ORM\Column(length: 160)]
    private string $nom;

    #[ORM\Column(length: 160, nullable: true)]
    private ?string $structure;

    #[ORM\Column(length: 160, nullable: true)]
    private ?string $fonction;

    #[ORM\Column(length: 160, nullable: true)]
    private ?string $contact;

    /** Signature manuscrite : image PNG en data URL. */
    #[ORM\Column(type: 'text')]
    private string $signature;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $signeAt;

    public function __construct(Reunion $reunion, ?Agent $agent, string $nom, ?string $structure, ?string $fonction, ?string $contact, string $signature, \DateTimeImmutable $signeAt)
    {
        $this->reunion = $reunion;
        $this->agent = $agent;
        $this->nom = $nom;
        $this->structure = $structure;
        $this->fonction = $fonction;
        $this->contact = $contact;
        $this->signature = $signature;
        $this->signeAt = $signeAt;
    }

    public function getAgent(): ?Agent
    {
        return $this->agent;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function getStructure(): ?string
    {
        return $this->structure;
    }

    public function getFonction(): ?string
    {
        return $this->fonction;
    }

    public function getContact(): ?string
    {
        return $this->contact;
    }

    public function getSigneAt(): \DateTimeImmutable
    {
        return $this->signeAt;
    }

    public function getSignature(): string
    {
        return $this->signature;
    }
}
