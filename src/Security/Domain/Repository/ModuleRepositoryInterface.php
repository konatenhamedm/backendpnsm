<?php

namespace App\Security\Domain\Repository;

use App\Security\Domain\Entity\Module;
use App\Security\Domain\Enum\ModuleCode;

interface ModuleRepositoryInterface
{
    public function findOneByCode(ModuleCode $code): ?Module;

    /**
     * @return list<Module>
     */
    public function findAllOrdered(): array;

    public function save(Module $module): void;
}
