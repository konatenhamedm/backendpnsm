<?php

namespace App\Planification\UI\Controller;

use App\Planification\Application\UseCase\TacheUseCase;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction;
use App\Security\UI\Attribute\RequiresPermission;
use App\Shared\UI\Controller\ApiInterface;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/administration/taches')]
#[OA\Tag(name: 'Tâches automatiques')]
class TacheController extends ApiInterface
{
    #[Route('', name: 'api_tache_index', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::LIRE)]
    public function index(TacheUseCase $use): JsonResponse
    {
        return $this->responseData($use->lister());
    }

    #[Route('/{code}/executions', name: 'api_tache_executions', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::LIRE)]
    public function executions(string $code, TacheUseCase $use): JsonResponse
    {
        return $this->responseData($use->executions($code));
    }

    #[Route('/{code}/lancer', name: 'api_tache_run', methods: ['POST'])]
    #[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::PARAMETRER)]
    public function lancer(string $code, TacheUseCase $use): JsonResponse
    {
        return $this->responseData($use->lancer($code));
    }

    #[Route('/{code}/activer', name: 'api_tache_enable', methods: ['POST'])]
    #[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::PARAMETRER)]
    public function activer(string $code, TacheUseCase $use): JsonResponse
    {
        return $this->responseData($use->activer($code, true));
    }

    #[Route('/{code}/desactiver', name: 'api_tache_disable', methods: ['POST'])]
    #[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::PARAMETRER)]
    public function desactiver(string $code, TacheUseCase $use): JsonResponse
    {
        return $this->responseData($use->activer($code, false));
    }
}
