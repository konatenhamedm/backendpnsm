<?php

namespace App\Projet\Domain\Entity;

use App\Organisation\Domain\Entity\Agent;
use App\Projet\Domain\Enum\StatutJalon;
use Doctrine\ORM\Mapping as ORM;

/**
 * Étape d'un projet, pondérée : la somme des poids fait 100 %.
 */
#[ORM\Entity]
#[ORM\Table(name: 'jalon')]
class Jalon
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'jalons')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Projet $projet;

    #[ORM\Column(length: 255)]
    private string $libelle;

    #[ORM\Column]
    private int $poids;

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $echeance;

    #[ORM\ManyToOne]
    private ?Agent $responsable;

    #[ORM\Column(length: 20, enumType: StatutJalon::class)]
    private StatutJalon $statut = StatutJalon::A_VENIR;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $termineAt = null;

    public function __construct(Projet $projet, string $libelle, int $poids, \DateTimeImmutable $echeance, ?Agent $responsable)
    {
        $this->projet = $projet;
        $this->libelle = $libelle;
        $this->poids = $poids;
        $this->echeance = $echeance;
        $this->responsable = $responsable;
    }

    public function modifier(string $libelle, int $poids, \DateTimeImmutable $echeance, ?Agent $responsable): void
    {
        $this->libelle = $libelle;
        $this->poids = $poids;
        $this->echeance = $echeance;
        $this->responsable = $responsable;
    }

    public function avancer(StatutJalon $statut, \DateTimeImmutable $maintenant): void
    {
        $this->statut = $statut;
        $this->termineAt = $statut === StatutJalon::TERMINE ? $maintenant : null;
    }

    public function estEnRetard(\DateTimeImmutable $aujourdhui): bool
    {
        return $this->statut !== StatutJalon::TERMINE && $this->echeance < $aujourdhui->setTime(0, 0);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProjet(): Projet
    {
        return $this->projet;
    }

    public function getLibelle(): string
    {
        return $this->libelle;
    }

    public function getPoids(): int
    {
        return $this->poids;
    }

    public function getEcheance(): \DateTimeImmutable
    {
        return $this->echeance;
    }

    public function getResponsable(): ?Agent
    {
        return $this->responsable;
    }

    public function getStatut(): StatutJalon
    {
        return $this->statut;
    }

    public function getTermineAt(): ?\DateTimeImmutable
    {
        return $this->termineAt;
    }
}
