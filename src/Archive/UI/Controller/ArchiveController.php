<?php

namespace App\Archive\UI\Controller;

use App\Archive\Application\DTO\ClasserRequest;
use App\Archive\Application\DTO\LotRequest;
use App\Archive\Application\DTO\SaveRubriqueRequest;
use App\Archive\Application\UseCase\ArchiveUseCase;
use App\Archive\Application\UseCase\PlanClassementUseCase;
use App\Archive\Domain\Enum\AccesArchive;
use App\Archive\Domain\Enum\StatutArchive;
use App\Archive\Domain\Enum\TypeDossier;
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
 * M11 Archives : recherche, classement, décision à l'échéance, lots papier et plan de classement.
 */
#[Route('/archives')]
#[OA\Tag(name: 'Archives')]
class ArchiveController extends ApiInterface
{
    /** Onglets : toutes, a_classer ; filtres ?q (plein texte), ?statut, ?type, ?acces, ?rubriqueId. */
    #[Route('', name: 'api_archive_index', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::ARCHIVES, PermissionAction::LIRE)]
    public function index(Request $request, ArchiveUseCase $use): JsonResponse
    {
        $q = $request->query;

        return $this->responsePage($use->lister(
            PageRequest::fromRequest($request), $q->getString('onglet', 'toutes'), $q->get('q'), StatutArchive::tryFrom($q->getString('statut')),
            TypeDossier::tryFrom($q->getString('type')), AccesArchive::tryFrom($q->getString('acces')), $q->has('rubriqueId') ? $q->getInt('rubriqueId') : null,
        ));
    }

    #[Route('/plan', name: 'api_archive_plan', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::ARCHIVES, PermissionAction::LIRE)]
    public function plan(PlanClassementUseCase $use): JsonResponse
    {
        return $this->responseData($use->lister());
    }

    #[Route('/plan', name: 'api_archive_plan_create', methods: ['POST'])]
    #[RequiresPermission(ModuleCode::ARCHIVES, PermissionAction::PARAMETRER)]
    public function creerRubrique(#[MapRequestPayload] SaveRubriqueRequest $demande, PlanClassementUseCase $use): JsonResponse
    {
        return $this->responseCreated($use->creer($demande));
    }

    #[Route('/plan/{id}', name: 'api_archive_plan_update', requirements: ['id' => '\d+'], methods: ['PUT', 'PATCH'])]
    #[RequiresPermission(ModuleCode::ARCHIVES, PermissionAction::PARAMETRER)]
    public function modifierRubrique(int $id, #[MapRequestPayload] SaveRubriqueRequest $demande, PlanClassementUseCase $use): JsonResponse
    {
        return $this->responseData($use->modifier($id, $demande));
    }

    #[Route('/lots', name: 'api_archive_lot', methods: ['POST'])]
    #[RequiresPermission(ModuleCode::ARCHIVES, PermissionAction::ARCHIVER)]
    public function lot(#[MapRequestPayload] LotRequest $demande, ArchiveUseCase $use): JsonResponse
    {
        return $this->responseCreated($use->numeriserLot($demande));
    }

    #[Route('/{id}', name: 'api_archive_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[RequiresPermission(ModuleCode::ARCHIVES, PermissionAction::LIRE)]
    public function show(int $id, ArchiveUseCase $use): JsonResponse
    {
        return $this->responseData($use->voir($id, $this->acteur()));
    }

    /** Classe une archive, ou modifie son classement : rubrique, durée, accès. */
    #[Route('/{id}/classement', name: 'api_archive_classer', requirements: ['id' => '\d+'], methods: ['PUT'])]
    #[RequiresPermission(ModuleCode::ARCHIVES, PermissionAction::ARCHIVER)]
    public function classer(int $id, #[MapRequestPayload] ClasserRequest $demande, ArchiveUseCase $use): JsonResponse
    {
        return $this->responseData($use->classer($id, $demande, $this->acteur()));
    }

    /** À l'échéance : conserver (définitivement) ou detruire (motif). */
    #[Route('/{id}/actions/{action}', name: 'api_archive_action', requirements: ['id' => '\d+', 'action' => 'conserver|detruire'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::ARCHIVES, PermissionAction::ARCHIVER)]
    public function action(int $id, string $action, Request $request, ArchiveUseCase $use): JsonResponse
    {
        return $this->responseData($use->decider($id, $action, $this->acteur(), $request->getPayload()->get('motif')));
    }
}
