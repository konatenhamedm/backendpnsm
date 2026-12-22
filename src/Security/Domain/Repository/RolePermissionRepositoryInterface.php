<?php

namespace App\Security\Domain\Repository;

use App\Security\Domain\Entity\Module;
use App\Security\Domain\Entity\Role;
use App\Security\Domain\Entity\RolePermission;
use App\Security\Domain\Enum\ModuleCode;

interface RolePermissionRepositoryInterface
{
    public function findOne(Role $role, Module $module): ?RolePermission;

    /**
     * Cases de la matrice concernant les rôles donnés (tous modules ou un seul).
     *
     * @param list<Role> $roles
     *
     * @return list<RolePermission>
     */
    public function findForRoles(array $roles, ?ModuleCode $module = null): array;

    /**
     * @return list<RolePermission>
     */
    public function findAllOrdered(): array;

    public function save(RolePermission $permission): void;
}
