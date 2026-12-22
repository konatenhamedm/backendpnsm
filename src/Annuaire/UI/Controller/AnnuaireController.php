<?php

namespace App\Annuaire\UI\Controller;

use App\Annuaire\Application\DTO\SaveOrganismeRequest;
use App\Annuaire\Application\UseCase\ConsulterAnnuaireUseCase;
use App\Annuaire\Application\UseCase\SaveOrganismeUseCase;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction;
use App\Security\UI\Attribute\RequiresPermission;
use App\Shared\Application\Service\PageRequest;
use App\Shared\UI\Controller\ApiInterface;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Annuaire des organisations partenaires, partagé avec le guichet, le courrier et les projets.
 */
#[Route('/annuaire')]
#[OA\Tag(name: 'Annuaire')]
class AnnuaireController extends ApiInterface
{
    /** Filtres : ?q (nom, sigle, point focal, e-mail), ?type, ?inactifs=1. */
    #[Route('', name: 'api_annuaire_index', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::DOCUMENTS, PermissionAction::LIRE)]
    public function index(Request $request, ConsulterAnnuaireUseCase $use): JsonResponse
    {
        $q = $request->query;

        return $this->responsePage($use->lister(PageRequest::fromRequest($request), $q->get('q'), $q->get('type'), $q->getBoolean('inactifs')));
    }

    #[Route('', name: 'api_annuaire_create', methods: ['POST'])]
    #[RequiresPermission(ModuleCode::DOCUMENTS, PermissionAction::CREER)]
    public function create(#[MapRequestPayload] SaveOrganismeRequest $demande, SaveOrganismeUseCase $save): JsonResponse
    {
        return $this->responseCreated($save->execute(null, $demande));
    }

    #[Route('/{id}', name: 'api_annuaire_update', requirements: ['id' => '\d+'], methods: ['PUT', 'PATCH'])]
    #[RequiresPermission(ModuleCode::DOCUMENTS, PermissionAction::CREER)]
    public function update(int $id, #[MapRequestPayload] SaveOrganismeRequest $demande, SaveOrganismeUseCase $save): JsonResponse
    {
        return $this->responseData($save->execute($id, $demande));
    }
}
