<?php

namespace App\Security\Domain\Entity;

use App\Shared\Domain\Trait\CommonFieldsTrait;
use Doctrine\ORM\Mapping as ORM;

/**
 * Délégation : pendant une période, le délégué agit à la place du délégant (intérim, absence).
 * Elle expire seule à sa date de fin et peut être révoquée à tout moment.
 */
#[ORM\Entity]
#[ORM\Table(name: 'delegation')]
#[ORM\HasLifecycleCallbacks]
class Delegation
{
    use CommonFieldsTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Utilisateur $delegant;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Utilisateur $delegue;

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $dateDebut;

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $dateFin;

    #[ORM\Column(length: 255)]
    private string $motif;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $revoqueeAt = null;

    public function __construct(Utilisateur $delegant, Utilisateur $delegue, \DateTimeImmutable $dateDebut, \DateTimeImmutable $dateFin, string $motif)
    {
        $this->delegant = $delegant;
        $this->delegue = $delegue;
        $this->dateDebut = $dateDebut;
        $this->dateFin = $dateFin;
        $this->motif = $motif;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDelegant(): Utilisateur
    {
        return $this->delegant;
    }

    public function getDelegue(): Utilisateur
    {
        return $this->delegue;
    }

    public function getDateDebut(): \DateTimeImmutable
    {
        return $this->dateDebut;
    }

    public function getDateFin(): \DateTimeImmutable
    {
        return $this->dateFin;
    }

    public function getMotif(): string
    {
        return $this->motif;
    }

    public function getRevoqueeAt(): ?\DateTimeImmutable
    {
        return $this->revoqueeAt;
    }

    public function revoquer(): void
    {
        $this->revoqueeAt = new \DateTimeImmutable();
    }

    public function estEffective(\DateTimeImmutable $date = new \DateTimeImmutable()): bool
    {
        $jour = $date->setTime(0, 0);

        return $this->revoqueeAt === null && $this->dateDebut <= $jour && $this->dateFin >= $jour
            && $this->delegant->isActive() && $this->delegue->isActive();
    }
}
