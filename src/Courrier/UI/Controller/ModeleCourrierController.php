<?php

namespace App\Courrier\UI\Controller;

use App\Courrier\Application\DTO\SaveModeleCourrierRequest;
use App\Courrier\Application\UseCase\ModeleCourrierUseCase;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction;
use App\Security\UI\Attribute\RequiresPermission;
use App\Shared\UI\Controller\ApiInterface;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Modèles de courrier proposés à la saisie (préremplissage). Personnels ou partagés.
 */
#[Route('/courriers/modeles')]
#[OA\Tag(name: 'Courriers')]
class ModeleCourrierController extends ApiInterface
{
    /** Filtre : ?usage=DEPART|ARRIVEE. */
    #[Route('', name: 'api_courrier_modele_index', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::COURRIER, PermissionAction::LIRE)]
    public function index(Request $request, ModeleCourrierUseCase $use): JsonResponse
    {
        return $this->responseData($use->lister($this->acteur(), $request->query->get('usage')));
    }

    #[Route('', name: 'api_courrier_modele_create', methods: ['POST'])]
    #[RequiresPermission(ModuleCode::COURRIER, PermissionAction::CREER)]
    public function create(#[MapRequestPayload] SaveModeleCourrierRequest $demande, ModeleCourrierUseCase $use): JsonResponse
    {
        return $this->responseCreated($use->enregistrer(null, $demande, $this->acteur()));
    }

    #[Route('/{id}', name: 'api_courrier_modele_update', requirements: ['id' => '\d+'], methods: ['PUT'])]
    #[RequiresPermission(ModuleCode::COURRIER, PermissionAction::CREER)]
    public function update(int $id, #[MapRequestPayload] SaveModeleCourrierRequest $demande, ModeleCourrierUseCase $use): JsonResponse
    {
        return $this->responseData($use->enregistrer($id, $demande, $this->acteur()));
    }

    #[Route('/{id}', name: 'api_courrier_modele_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[RequiresPermission(ModuleCode::COURRIER, PermissionAction::CREER)]
    public function delete(int $id, ModeleCourrierUseCase $use): JsonResponse
    {
        $use->supprimer($id, $this->acteur());

        return $this->responseEmpty();
    }
}
