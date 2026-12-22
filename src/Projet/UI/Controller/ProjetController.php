<?php

namespace App\Projet\UI\Controller;

use App\Projet\Application\DTO\AvancerJalonRequest;
use App\Projet\Application\DTO\JalonRequest;
use App\Projet\Application\DTO\LienRequest;
use App\Projet\Application\DTO\SaveProjetRequest;
use App\Projet\Application\UseCase\ConsulterProjetsUseCase;
use App\Projet\Application\UseCase\GererProjetUseCase;
use App\Projet\Application\UseCase\SaveProjetUseCase;
use App\Projet\Domain\Enum\Meteo;
use App\Projet\Domain\Enum\StatutProjet;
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
 * M8 Projets : portefeuille, fiche, jalons pondérés, météo calculée, liens vers missions, réunions et rapports.
 * Les droits propres à chaque projet (responsable, pôle, responsable de jalon) sont vérifiés dans les use cases.
 */
#[Route('/projets')]
#[OA\Tag(name: 'Projets')]
class ProjetController extends ApiInterface
{
    #[Route('', name: 'api_projet_index', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::PROJETS, PermissionAction::LIRE)]
    public function index(Request $request, ConsulterProjetsUseCase $use): JsonResponse
    {
        $q = $request->query;

        return $this->responsePage($use->lister(
            $this->acteur(), PageRequest::fromRequest($request), StatutProjet::tryFrom($q->getString('statut')), Meteo::tryFrom($q->getString('meteo')),
            $q->has('uniteId') ? $q->getInt('uniteId') : null, $q->get('q'),
        ));
    }

    /** Nombre de projets, budget cumulé, avancement moyen, météo : global et par pôle. */
    #[Route('/synthese', name: 'api_projet_synthese', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::PROJETS, PermissionAction::LIRE)]
    public function synthese(ConsulterProjetsUseCase $use): JsonResponse
    {
        return $this->responseData($use->synthese($this->acteur()));
    }

    #[Route('/{id}', name: 'api_projet_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[RequiresPermission(ModuleCode::PROJETS, PermissionAction::LIRE)]
    public function show(int $id, ConsulterProjetsUseCase $use): JsonResponse
    {
        return $this->responseData($use->voir($id, $this->acteur()));
    }

    #[Route('', name: 'api_projet_create', methods: ['POST'])]
    #[RequiresPermission(ModuleCode::PROJETS, PermissionAction::CREER)]
    public function create(#[MapRequestPayload] SaveProjetRequest $demande, SaveProjetUseCase $save): JsonResponse
    {
        return $this->responseCreated($save->execute(null, $demande, $this->acteur()));
    }

    #[Route('/{id}', name: 'api_projet_update', requirements: ['id' => '\d+'], methods: ['PUT'])]
    #[RequiresPermission(ModuleCode::PROJETS, PermissionAction::LIRE)]
    public function update(int $id, #[MapRequestPayload] SaveProjetRequest $demande, SaveProjetUseCase $save): JsonResponse
    {
        return $this->responseData($save->execute($id, $demande, $this->acteur()));
    }

    /** Étapes : demarrer, suspendre (motif), reprendre, cloturer. */
    #[Route('/{id}/actions/{action}', name: 'api_projet_action', requirements: ['id' => '\d+', 'action' => 'demarrer|suspendre|reprendre|cloturer'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::PROJETS, PermissionAction::LIRE)]
    public function action(int $id, string $action, Request $request, GererProjetUseCase $use): JsonResponse
    {
        return $this->responseData($use->action($id, $action, $this->acteur(), $request->getPayload()->get('motif')));
    }

    #[Route('/{id}/jalons', name: 'api_projet_jalon_add', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::PROJETS, PermissionAction::LIRE)]
    public function ajouterJalon(int $id, #[MapRequestPayload] JalonRequest $demande, GererProjetUseCase $use): JsonResponse
    {
        return $this->responseData($use->ajouterJalon($id, $demande, $this->acteur()), 201);
    }

    #[Route('/{id}/jalons/{jalonId}', name: 'api_projet_jalon_update', requirements: ['id' => '\d+', 'jalonId' => '\d+'], methods: ['PUT'])]
    #[RequiresPermission(ModuleCode::PROJETS, PermissionAction::LIRE)]
    public function modifierJalon(int $id, int $jalonId, #[MapRequestPayload] JalonRequest $demande, GererProjetUseCase $use): JsonResponse
    {
        return $this->responseData($use->modifierJalon($id, $jalonId, $demande, $this->acteur()));
    }

    #[Route('/{id}/jalons/{jalonId}', name: 'api_projet_jalon_delete', requirements: ['id' => '\d+', 'jalonId' => '\d+'], methods: ['DELETE'])]
    #[RequiresPermission(ModuleCode::PROJETS, PermissionAction::LIRE)]
    public function retirerJalon(int $id, int $jalonId, GererProjetUseCase $use): JsonResponse
    {
        return $this->responseData($use->retirerJalon($id, $jalonId, $this->acteur()));
    }

    /** Mise à jour de l'état d'un jalon par son responsable ou par le responsable du projet. */
    #[Route('/{id}/jalons/{jalonId}/avancement', name: 'api_projet_jalon_avance', requirements: ['id' => '\d+', 'jalonId' => '\d+'], methods: ['PUT'])]
    #[RequiresPermission(ModuleCode::PROJETS, PermissionAction::LIRE)]
    public function avancerJalon(int $id, int $jalonId, #[MapRequestPayload] AvancerJalonRequest $demande, GererProjetUseCase $use): JsonResponse
    {
        return $this->responseData($use->avancerJalon($id, $jalonId, $demande, $this->acteur()));
    }

    #[Route('/{id}/liens', name: 'api_projet_lien_add', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::PROJETS, PermissionAction::LIRE)]
    public function lier(int $id, #[MapRequestPayload] LienRequest $demande, GererProjetUseCase $use): JsonResponse
    {
        return $this->responseData($use->lier($id, $demande, $this->acteur()), 201);
    }

    #[Route('/{id}/liens/{lienId}', name: 'api_projet_lien_delete', requirements: ['id' => '\d+', 'lienId' => '\d+'], methods: ['DELETE'])]
    #[RequiresPermission(ModuleCode::PROJETS, PermissionAction::LIRE)]
    public function delier(int $id, int $lienId, GererProjetUseCase $use): JsonResponse
    {
        return $this->responseData($use->delier($id, $lienId, $this->acteur()));
    }
}
