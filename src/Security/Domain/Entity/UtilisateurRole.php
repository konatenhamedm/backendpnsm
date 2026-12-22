<?php

namespace App\Security\Domain\Entity;

use App\Organisation\Domain\Entity\Unite;
use Doctrine\ORM\Mapping as ORM;

/**
 * Attribution d'un rôle à un compte, éventuellement limitée dans le temps.
 */
#[ORM\Entity]
#[ORM\Table(name: 'utilisateur_role')]
class UtilisateurRole
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'attributions')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Utilisateur $utilisateur;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Role $role;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $dateDebut;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $dateFin;

    /** Unité sur laquelle porte le rôle (rôles de pôle) ; vide = unité du dossier agent. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Unite $unite;

    public function __construct(Utilisateur $utilisateur, Role $role, ?\DateTimeImmutable $dateDebut = null, ?\DateTimeImmutable $dateFin = null, ?Unite $unite = null)
    {
        $this->unite = $unite;
        $this->utilisateur = $utilisateur;
        $this->role = $role;
        $this->dateDebut = $dateDebut;
        $this->dateFin = $dateFin;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRole(): Role
    {
        return $this->role;
    }

    public function getUnite(): ?Unite
    {
        return $this->unite;
    }

    public function getDateDebut(): ?\DateTimeImmutable
    {
        return $this->dateDebut;
    }

    public function getDateFin(): ?\DateTimeImmutable
    {
        return $this->dateFin;
    }

    /**
     * Un rôle temporaire cesse de s'appliquer à sa date de fin (incluse).
     */
    public function estEffectifLe(\DateTimeImmutable $date): bool
    {
        $jour = $date->setTime(0, 0);

        return $this->role->isActive()
            && ($this->dateDebut === null || $this->dateDebut <= $jour)
            && ($this->dateFin === null || $this->dateFin >= $jour);
    }
}
