<?php

namespace App\Document\UI\Controller;

use App\Document\Application\DTO\SaveNoteRequest;
use App\Document\Application\UseCase\NoteServiceUseCase;
use App\Document\Domain\Enum\StatutNote;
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
 * M10 Notes de service. Chaque destinataire accède à ses notes publiées et accuse lecture ; les droits de chaque note sont vérifiés dans le use case.
 */
#[Route('/notes-de-service')]
#[OA\Tag(name: 'Notes de service')]
class NoteServiceController extends ApiInterface
{
    /** Onglets : toutes, a_lire (publiées, non lues par moi), a_signer ; ?statut, ?q. */
    #[Route('', name: 'api_note_index', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::DOCUMENTS, PermissionAction::LIRE)]
    public function index(Request $request, NoteServiceUseCase $use): JsonResponse
    {
        $q = $request->query;

        return $this->responsePage($use->lister($this->acteur(), PageRequest::fromRequest($request), $q->getString('onglet', 'toutes'), StatutNote::tryFrom($q->getString('statut')), $q->get('q')));
    }

    #[Route('/{id}', name: 'api_note_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[RequiresPermission(ModuleCode::DOCUMENTS, PermissionAction::LIRE)]
    public function show(int $id, NoteServiceUseCase $use): JsonResponse
    {
        return $this->responseData($use->voir($id, $this->acteur()));
    }

    #[Route('', name: 'api_note_create', methods: ['POST'])]
    #[RequiresPermission(ModuleCode::DOCUMENTS, PermissionAction::CREER)]
    public function create(#[MapRequestPayload] SaveNoteRequest $demande, NoteServiceUseCase $use): JsonResponse
    {
        return $this->responseCreated($use->enregistrer(null, $demande, $this->acteur()));
    }

    #[Route('/{id}', name: 'api_note_update', requirements: ['id' => '\d+'], methods: ['PUT', 'PATCH'])]
    #[RequiresPermission(ModuleCode::DOCUMENTS, PermissionAction::CREER)]
    public function update(int $id, #[MapRequestPayload] SaveNoteRequest $demande, NoteServiceUseCase $use): JsonResponse
    {
        return $this->responseData($use->enregistrer($id, $demande, $this->acteur()));
    }

    /** Étapes : soumettre_visa, signer, rejeter (motif), publier, abroger (motif). */
    #[Route('/{id}/actions/{action}', name: 'api_note_action', requirements: ['id' => '\d+', 'action' => 'soumettre_visa|signer|rejeter|publier|abroger'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::DOCUMENTS, PermissionAction::LIRE)]
    public function action(int $id, string $action, Request $request, NoteServiceUseCase $use): JsonResponse
    {
        return $this->responseData($use->action($id, $action, $this->acteur(), $request->getPayload()->get('motif')));
    }

    #[Route('/{id}/lire', name: 'api_note_read', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::DOCUMENTS, PermissionAction::LIRE)]
    public function lire(int $id, NoteServiceUseCase $use): JsonResponse
    {
        return $this->responseData($use->accuserLecture($id, $this->acteur()));
    }
}
