<?php

namespace App\Security\Application\UseCase\Permission;

use App\Security\Application\DTO\Permission\PermissionMatrixResponse;
use App\Security\Domain\Entity\RolePermission;
use App\Security\Domain\Enum\PermissionAction;
use App\Security\Domain\Repository\ModuleRepositoryInterface;
use App\Security\Domain\Repository\RolePermissionRepositoryInterface;
use App\Security\Domain\Repository\RoleRepositoryInterface;

class GetPermissionMatrixUseCase
{
    public function __construct(
        private readonly RoleRepositoryInterface $roles,
        private readonly ModuleRepositoryInterface $modules,
        private readonly RolePermissionRepositoryInterface $permissions,
    ) {
    }

    public function execute(): PermissionMatrixResponse
    {
        return new PermissionMatrixResponse(
            array_map(static fn ($r) => ['code' => $r->getCode()->value, 'nom' => $r->getNom()], $this->roles->findAllActive()),
            array_map(static fn ($m) => ['code' => $m->getCode()->value, 'nom' => $m->getNom()], $this->modules->findAllOrdered()),
            array_map(static fn (PermissionAction $a) => ['code' => $a->value, 'label' => $a->label()], PermissionAction::cases()),
            array_map(static fn (RolePermission $p) => [
                'role' => $p->getRole()->getCode()->value,
                'module' => $p->getModule()->getCode()->value,
                'actions' => array_map(static fn ($a) => $a->value, $p->getActions()),
                'actionsInterim' => array_map(static fn ($a) => $a->value, $p->getActionsInterim()),
            ], $this->permissions->findAllOrdered()),
        );
    }
}
