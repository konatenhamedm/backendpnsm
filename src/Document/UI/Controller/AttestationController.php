<?php

namespace App\Document\UI\Controller;

use App\Document\Application\DTO\SaveAttestationRequest;
use App\Document\Application\UseCase\AttestationUseCase;
use App\Document\Domain\Enum\StatutApprobation;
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
 * M10 Attestations de stage et de travail : préparées ici, signées au parapheur.
 */
#[Route('/attestations')]
#[OA\Tag(name: 'Attestations')]
class AttestationController extends ApiInterface
{
    /** Onglets : toutes, a_signer ; ?statut, ?q. */
    #[Route('', name: 'api_attestation_index', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::DOCUMENTS, PermissionAction::LIRE)]
    public function index(Request $request, AttestationUseCase $use): JsonResponse
    {
        $q = $request->query;

        return $this->responsePage($use->lister($this->acteur(), PageRequest::fromRequest($request), $q->getString('onglet', 'toutes'), StatutApprobation::tryFrom($q->getString('statut')), $q->get('q')));
    }

    #[Route('/{id}', name: 'api_attestation_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[RequiresPermission(ModuleCode::DOCUMENTS, PermissionAction::LIRE)]
    public function show(int $id, AttestationUseCase $use): JsonResponse
    {
        return $this->responseData($use->voir($id, $this->acteur()));
    }

    #[Route('', name: 'api_attestation_create', methods: ['POST'])]
    #[RequiresPermission(ModuleCode::DOCUMENTS, PermissionAction::CREER)]
    public function create(#[MapRequestPayload] SaveAttestationRequest $demande, AttestationUseCase $use): JsonResponse
    {
        return $this->responseCreated($use->creer($demande, $this->acteur()));
    }

    /** Étapes : soumettre_visa, signer, rejeter (motif). */
    #[Route('/{id}/actions/{action}', name: 'api_attestation_action', requirements: ['id' => '\d+', 'action' => 'soumettre_visa|signer|rejeter'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::DOCUMENTS, PermissionAction::LIRE)]
    public function action(int $id, string $action, Request $request, AttestationUseCase $use): JsonResponse
    {
        return $this->responseData($use->action($id, $action, $this->acteur(), $request->getPayload()->get('motif')));
    }
}
