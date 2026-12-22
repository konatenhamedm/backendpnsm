<?php

namespace App\Security\Application\UseCase\Permission;

use App\Security\Application\DTO\Permission\UpdateRolePermissionRequest;
use App\Security\Application\Service\AuditLogger;
use App\Security\Domain\Entity\RolePermission;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction;
use App\Security\Domain\Enum\RoleCode;
use App\Security\Domain\Repository\ModuleRepositoryInterface;
use App\Security\Domain\Repository\RolePermissionRepositoryInterface;
use App\Security\Domain\Repository\RoleRepositoryInterface;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\NotFoundException;

class UpdateRolePermissionUseCase
{
    public function __construct(
        private readonly RoleRepositoryInterface $roles,
        private readonly ModuleRepositoryInterface $modules,
        private readonly RolePermissionRepositoryInterface $permissions,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(RoleCode $roleCode, ModuleCode $moduleCode, UpdateRolePermissionRequest $demande): void
    {
        $role = $this->roles->findOneByCode($roleCode) ?? throw new NotFoundException('Rôle', $roleCode->value);
        $module = $this->modules->findOneByCode($moduleCode) ?? throw new NotFoundException('Module', $moduleCode->value);

        // Garde-fou : l'administrateur ne doit jamais pouvoir se retirer l'accès au paramétrage.
        if ($roleCode === RoleCode::ADMIN && $moduleCode === ModuleCode::ADMINISTRATION
            && !\in_array(PermissionAction::PARAMETRER, $demande->actions, true)) {
            throw new DomainException('L\'administrateur doit conserver le droit de paramétrer l\'administration.');
        }

        $case = $this->permissions->findOne($role, $module) ?? new RolePermission($role, $module);
        $case->definir($demande->actions, $demande->actionsInterim);
        $this->permissions->save($case);

        $this->audit->log('permission.modifiee', 'RolePermission', $roleCode->value . '/' . $moduleCode->value, [
            'actions' => array_map(static fn ($a) => $a->value, $case->getActions()),
            'actionsInterim' => array_map(static fn ($a) => $a->value, $case->getActionsInterim()),
        ]);
    }
}
