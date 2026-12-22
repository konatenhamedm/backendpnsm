<?php

namespace App\Security\Application\DTO\Permission;

use App\Security\Domain\Enum\PermissionAction;

final readonly class UpdateRolePermissionRequest
{
    /**
     * @param list<PermissionAction> $actions        actions permises en temps normal
     * @param list<PermissionAction> $actionsInterim actions permises seulement pendant un intérim déclaré
     */
    public function __construct(
        public array $actions = [],
        public array $actionsInterim = [],
    ) {
    }
}
