<?php

namespace App\Document\UI\Controller;

use App\Document\Application\DTO\SaveBonCommandeRequest;
use App\Document\Application\UseCase\BonCommandeUseCase;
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
 * M10 Bons de commande : rédigés ici, visés par la DAF et signés par le Directeur au parapheur.
 */
#[Route('/bons-de-commande')]
#[OA\Tag(name: 'Bons de commande')]
class BonCommandeController extends ApiInterface
{
    /** Onglets : toutes, a_signer ; ?statut, ?q. */
    #[Route('', name: 'api_bon_commande_index', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::DOCUMENTS, PermissionAction::LIRE)]
    public function index(Request $request, BonCommandeUseCase $use): JsonResponse
    {
        $q = $request->query;

        return $this->responsePage($use->lister($this->acteur(), PageRequest::fromRequest($request), $q->getString('onglet', 'toutes'), StatutApprobation::tryFrom($q->getString('statut')), $q->get('q')));
    }

    #[Route('/{id}', name: 'api_bon_commande_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[RequiresPermission(ModuleCode::DOCUMENTS, PermissionAction::LIRE)]
    public function show(int $id, BonCommandeUseCase $use): JsonResponse
    {
        return $this->responseData($use->voir($id, $this->acteur()));
    }

    #[Route('', name: 'api_bon_commande_create', methods: ['POST'])]
    #[RequiresPermission(ModuleCode::DOCUMENTS, PermissionAction::CREER)]
    public function create(#[MapRequestPayload] SaveBonCommandeRequest $demande, BonCommandeUseCase $use): JsonResponse
    {
        return $this->responseCreated($use->enregistrer(null, $demande, $this->acteur()));
    }

    #[Route('/{id}', name: 'api_bon_commande_update', requirements: ['id' => '\d+'], methods: ['PUT', 'PATCH'])]
    #[RequiresPermission(ModuleCode::DOCUMENTS, PermissionAction::CREER)]
    public function update(int $id, #[MapRequestPayload] SaveBonCommandeRequest $demande, BonCommandeUseCase $use): JsonResponse
    {
        return $this->responseData($use->enregistrer($id, $demande, $this->acteur()));
    }

    /** Étapes : soumettre_visa, viser, signer, rejeter (motif). */
    #[Route('/{id}/actions/{action}', name: 'api_bon_commande_action', requirements: ['id' => '\d+', 'action' => 'soumettre_visa|viser|signer|rejeter'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::DOCUMENTS, PermissionAction::LIRE)]
    public function action(int $id, string $action, Request $request, BonCommandeUseCase $use): JsonResponse
    {
        return $this->responseData($use->action($id, $action, $this->acteur(), $request->getPayload()->get('motif')));
    }
}
