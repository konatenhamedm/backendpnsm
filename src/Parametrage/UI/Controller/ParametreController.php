<?php

namespace App\Parametrage\UI\Controller;

use App\Parametrage\Application\DTO\JourFerieRequest;
use App\Parametrage\Application\DTO\UpdateParametreRequest;
use App\Parametrage\Application\UseCase\JourFerieUseCase;
use App\Parametrage\Application\UseCase\ParametreUseCase;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction;
use App\Security\UI\Attribute\RequiresPermission;
use App\Shared\UI\Controller\ApiInterface;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/parametrage')]
#[OA\Tag(name: 'Paramètres')]
class ParametreController extends ApiInterface
{
    #[Route('/parametres', name: 'api_parametrage_parametre_index', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::LIRE)]
    public function index(ParametreUseCase $parametres): JsonResponse
    {
        return $this->responseData($parametres->lister());
    }

    #[Route('/parametres/{cle}', name: 'api_parametrage_parametre_update', methods: ['PUT'])]
    #[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::PARAMETRER)]
    public function update(string $cle, #[MapRequestPayload] UpdateParametreRequest $demande, ParametreUseCase $parametres): JsonResponse
    {
        return $this->responseData($parametres->modifier($cle, $demande->valeur));
    }

    #[Route('/jours-feries', name: 'api_parametrage_ferie_index', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::PILOTAGE, PermissionAction::LIRE)]
    public function feries(JourFerieUseCase $jours): JsonResponse
    {
        return $this->responseData($jours->lister());
    }

    #[Route('/jours-feries', name: 'api_parametrage_ferie_create', methods: ['POST'])]
    #[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::PARAMETRER)]
    public function ajouterFerie(#[MapRequestPayload] JourFerieRequest $demande, JourFerieUseCase $jours): JsonResponse
    {
        return $this->responseCreated($jours->ajouter($demande));
    }

    #[Route('/jours-feries/{id}', name: 'api_parametrage_ferie_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::PARAMETRER)]
    public function supprimerFerie(int $id, JourFerieUseCase $jours): JsonResponse
    {
        $jours->supprimer($id);

        return $this->responseEmpty();
    }
}
