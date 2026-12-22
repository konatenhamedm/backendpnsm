<?php

namespace App\Security\Domain\Repository;

use App\Security\Domain\Entity\Role;
use App\Security\Domain\Enum\RoleCode;

interface RoleRepositoryInterface
{
    public function findOneByCode(RoleCode $code): ?Role;

    /**
     * @return list<Role>
     */
    public function findAllActive(): array;

    public function save(Role $role): void;
}
