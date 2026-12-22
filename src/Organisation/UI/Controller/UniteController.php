<?php

namespace App\Organisation\UI\Controller;

use App\Organisation\Application\DTO\Unite\SaveUniteRequest;
use App\Organisation\Application\UseCase\Unite\ListUnitesUseCase;
use App\Organisation\Application\UseCase\Unite\SaveUniteUseCase;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction;
use App\Security\UI\Attribute\RequiresPermission;
use App\Shared\UI\Controller\ApiInterface;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/organisation/unites')]
#[OA\Tag(name: 'Unités et pôles')]
class UniteController extends ApiInterface
{
    #[Route('', name: 'api_organisation_unite_index', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::PILOTAGE, PermissionAction::LIRE)]
    public function index(ListUnitesUseCase $liste): JsonResponse
    {
        return $this->responseData($liste->execute());
    }

    #[Route('', name: 'api_organisation_unite_create', methods: ['POST'])]
    #[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::PARAMETRER)]
    public function create(#[MapRequestPayload] SaveUniteRequest $demande, SaveUniteUseCase $save): JsonResponse
    {
        return $this->responseCreated($save->execute(null, $demande));
    }

    #[Route('/{id}', name: 'api_organisation_unite_update', requirements: ['id' => '\d+'], methods: ['PUT', 'PATCH'])]
    #[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::PARAMETRER)]
    public function update(int $id, #[MapRequestPayload] SaveUniteRequest $demande, SaveUniteUseCase $save): JsonResponse
    {
        return $this->responseData($save->execute($id, $demande));
    }
}
