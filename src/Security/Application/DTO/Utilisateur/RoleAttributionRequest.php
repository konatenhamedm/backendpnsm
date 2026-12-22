<?php

namespace App\Security\Application\DTO\Utilisateur;

use App\Security\Domain\Enum\RoleCode;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Un rôle attribué, éventuellement pour une période (le rôle cesse à sa date de fin).
 */
final readonly class RoleAttributionRequest
{
    public function __construct(
        public RoleCode $role,
        public ?\DateTimeImmutable $dateDebut = null,
        public ?\DateTimeImmutable $dateFin = null,
        /** Unité couverte, pour les rôles de pôle (sinon l'unité du dossier agent). */
        public ?int $uniteId = null,
    ) {
    }

    #[Assert\IsTrue(message: 'La date de fin doit suivre la date de début.')]
    public function isPeriodeValide(): bool
    {
        return $this->dateDebut === null || $this->dateFin === null || $this->dateFin >= $this->dateDebut;
    }
}
