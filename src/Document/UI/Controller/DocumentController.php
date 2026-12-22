<?php

namespace App\Document\UI\Controller;

use App\Document\Application\DTO\SaveDocumentRequest;
use App\Document\Application\DTO\VersionRequest;
use App\Document\Application\UseCase\BibliothequeUseCase;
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
 * M10 Bibliothèque de documents et modèles officiels. Le contenu d'une version se télécharge par /fichiers/{id}/contenu.
 */
#[Route('/documents')]
#[OA\Tag(name: 'Documents')]
class DocumentController extends ApiInterface
{
    /** Filtres : ?onglet=bibliotheque|modeles, ?categorie, ?q. */
    #[Route('', name: 'api_document_index', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::DOCUMENTS, PermissionAction::LIRE)]
    public function index(Request $request, BibliothequeUseCase $use): JsonResponse
    {
        $q = $request->query;

        return $this->responsePage($use->lister($this->acteur(), PageRequest::fromRequest($request), $q->getString('onglet') === 'modeles', $q->get('categorie'), $q->get('q')));
    }

    #[Route('/{id}', name: 'api_document_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[RequiresPermission(ModuleCode::DOCUMENTS, PermissionAction::LIRE)]
    public function show(int $id, BibliothequeUseCase $use): JsonResponse
    {
        return $this->responseData($use->voir($this->acteur(), $id));
    }

    #[Route('', name: 'api_document_create', methods: ['POST'])]
    #[RequiresPermission(ModuleCode::DOCUMENTS, PermissionAction::CREER)]
    public function create(#[MapRequestPayload] SaveDocumentRequest $demande, BibliothequeUseCase $use): JsonResponse
    {
        return $this->responseCreated($use->enregistrer(null, $demande, $this->acteur()));
    }

    #[Route('/{id}', name: 'api_document_update', requirements: ['id' => '\d+'], methods: ['PUT', 'PATCH'])]
    #[RequiresPermission(ModuleCode::DOCUMENTS, PermissionAction::CREER)]
    public function update(int $id, #[MapRequestPayload] SaveDocumentRequest $demande, BibliothequeUseCase $use): JsonResponse
    {
        return $this->responseData($use->enregistrer($id, $demande, $this->acteur()));
    }

    #[Route('/{id}/versions', name: 'api_document_version', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::DOCUMENTS, PermissionAction::CREER)]
    public function version(int $id, #[MapRequestPayload] VersionRequest $demande, BibliothequeUseCase $use): JsonResponse
    {
        return $this->responseCreated($use->nouvelleVersion($id, $demande, $this->acteur()));
    }
}
