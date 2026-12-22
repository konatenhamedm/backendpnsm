<?php

namespace App\Security\Application\DTO\Utilisateur;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class SetRolesRequest
{
    /**
     * @param list<RoleAttributionRequest> $roles
     */
    public function __construct(
        #[Assert\Count(min: 1, minMessage: 'Au moins un rôle est requis.')]
        #[Assert\Valid]
        public array $roles = [],
    ) {
    }
}
