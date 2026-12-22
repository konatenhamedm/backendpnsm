<?php

namespace App\Security\Application\DTO\Utilisateur;

use App\Security\Domain\Entity\UtilisateurRole;

final readonly class RoleAttributionResponse
{
    public function __construct(
        public string $role,
        public string $nom,
        public string $perimetre,
        public ?string $dateDebut,
        public ?string $dateFin,
        public ?string $unite,
    ) {
    }

    public static function from(UtilisateurRole $attribution): self
    {
        $role = $attribution->getRole();

        return new self(
            $role->getCode()->value,
            $role->getNom(),
            $role->getPerimetre()->value,
            $attribution->getDateDebut()?->format('Y-m-d'),
            $attribution->getDateFin()?->format('Y-m-d'),
            $attribution->getUnite()?->getCode(),
        );
    }
}
