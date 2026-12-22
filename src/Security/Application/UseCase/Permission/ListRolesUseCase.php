<?php

namespace App\Security\Application\UseCase\Permission;

use App\Security\Application\DTO\Permission\RoleResponse;
use App\Security\Domain\Repository\RoleRepositoryInterface;

class ListRolesUseCase
{
    public function __construct(private readonly RoleRepositoryInterface $roles)
    {
    }

    /**
     * @return list<RoleResponse>
     */
    public function execute(): array
    {
        return array_map(RoleResponse::from(...), $this->roles->findAllActive());
    }
}
