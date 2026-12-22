<?php

namespace App\Courrier\Application\Service;

use App\Courrier\Domain\Model\VisibiliteCourrier;
use App\Organisation\Application\Service\PerimetreService;
use App\Security\Application\Service\DelegationService;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\RoleCode;

/**
 * Traduit le compte connecté en périmètre de visibilité des courriers.
 */
class VisibiliteService
{
    public function __construct(
        private readonly PerimetreService $perimetre,
        private readonly DelegationService $delegations,
    ) {
    }

    public function pour(Utilisateur $utilisateur): VisibiliteCourrier
    {
        $portee = $this->perimetre->portee($utilisateur);

        return new VisibiliteCourrier(
            (int) $utilisateur->getId(),
            $portee->agentId,
            $portee->uniteIds,
            $portee->programme,
            $this->delegations->aUnDesRoles($utilisateur, [RoleCode::DIRECTEUR, RoleCode::ADJOINT, RoleCode::SECR_CENTRAL]),
        );
    }
}
