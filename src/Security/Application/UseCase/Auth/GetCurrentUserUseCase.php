<?php

namespace App\Security\Application\UseCase\Auth;

use App\Security\Application\DTO\Utilisateur\MeResponse;
use App\Security\Application\DTO\Utilisateur\UtilisateurResponse;
use App\Security\Application\Service\DelegationService;
use App\Security\Application\Service\PermissionChecker;
use App\Security\Domain\Entity\Utilisateur;

class GetCurrentUserUseCase
{
    public function __construct(private readonly PermissionChecker $permissions, private readonly DelegationService $delegations)
    {
    }

    public function execute(Utilisateur $utilisateur): MeResponse
    {
        return new MeResponse(
            UtilisateurResponse::from($utilisateur),
            $this->permissions->matricePour($utilisateur),
            $this->permissions->accedeAuParapheur($utilisateur),
            $this->delegations->enInterim($utilisateur),
        );
    }
}
