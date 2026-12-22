<?php

namespace App\Security\UI\Controller;

use App\Security\Application\DTO\Permission\UpdateRolePermissionRequest;
use App\Security\Application\UseCase\Permission\GetPermissionMatrixUseCase;
use App\Security\Application\UseCase\Permission\ListRolesUseCase;
use App\Security\Application\UseCase\Permission\ResetPermissionMatrixUseCase;
use App\Security\Application\UseCase\Permission\UpdateRolePermissionUseCase;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction;
use App\Security\Domain\Enum\RoleCode;
use App\Security\UI\Attribute\RequiresPermission;
use App\Shared\UI\Controller\ApiInterface;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/security')]
#[OA\Tag(name: 'Rôles et permissions')]
class PermissionController extends ApiInterface
{
    #[Route('/roles', name: 'api_security_role_index', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::LIRE)]
    public function roles(ListRolesUseCase $roles): JsonResponse
    {
        return $this->responseData($roles->execute());
    }

    #[Route('/permissions', name: 'api_security_permission_matrix', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::LIRE)]
    public function matrice(GetPermissionMatrixUseCase $matrice): JsonResponse
    {
        return $this->responseData($matrice->execute());
    }

    #[Route('/permissions/{role}/{module}', name: 'api_security_permission_update', methods: ['PUT'])]
    #[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::PARAMETRER)]
    public function modifier(
        RoleCode $role,
        ModuleCode $module,
        #[MapRequestPayload] UpdateRolePermissionRequest $demande,
        UpdateRolePermissionUseCase $modifier,
    ): JsonResponse {
        $modifier->execute($role, $module, $demande);

        return $this->responseEmpty();
    }

    #[Route('/permissions/reinitialiser', name: 'api_security_permission_reset', methods: ['POST'])]
    #[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::PARAMETRER)]
    public function reinitialiser(ResetPermissionMatrixUseCase $reinitialiser): JsonResponse
    {
        $reinitialiser->execute();

        return $this->responseEmpty();
    }
}
