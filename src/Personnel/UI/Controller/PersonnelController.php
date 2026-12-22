<?php

namespace App\Personnel\UI\Controller;

use App\Personnel\Application\DTO\DemandeProfilRequest;
use App\Personnel\Application\DTO\EvenementRequest;
use App\Personnel\Application\DTO\RapportStageRequest;
use App\Personnel\Application\DTO\RefusRequest;
use App\Personnel\Application\DTO\SaveStageRequest;
use App\Personnel\Application\UseCase\DemandeProfilUseCase;
use App\Personnel\Application\UseCase\DossierUseCase;
use App\Personnel\Application\UseCase\EffectifsUseCase;
use App\Personnel\Application\UseCase\StageUseCase;
use App\Personnel\Domain\Enum\StatutDemandeProfil;
use App\Personnel\Domain\Enum\StatutStage;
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
 * M9 Personnel : dossiers des agents, mises à jour de profil, stagiaires et effectifs.
 * La liste des agents elle-même est servie par /organisation/agents.
 */
#[Route('/personnel')]
#[OA\Tag(name: 'Personnel')]
class PersonnelController extends ApiInterface
{
    #[Route('/effectifs', name: 'api_personnel_effectifs', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::PERSONNEL, PermissionAction::LIRE)]
    public function effectifs(EffectifsUseCase $use): JsonResponse
    {
        return $this->responseData($use->execute($this->acteur()));
    }

    /** « Mon dossier » : accessible à tout compte rattaché à un agent. */
    #[Route('/mon-dossier', name: 'api_personnel_mon_dossier', methods: ['GET'])]
    public function monDossier(DossierUseCase $use): JsonResponse
    {
        return $this->responseData($use->monDossier($this->acteur()));
    }

    #[Route('/mon-dossier/demande-profil', name: 'api_personnel_demande_profil', methods: ['POST'])]
    public function demanderMiseAJour(#[MapRequestPayload] DemandeProfilRequest $demande, DemandeProfilUseCase $use): JsonResponse
    {
        return $this->responseCreated($use->soumettre($this->acteur(), $demande));
    }

    #[Route('/agents/{id}/dossier', name: 'api_personnel_dossier', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[RequiresPermission(ModuleCode::PERSONNEL, PermissionAction::LIRE)]
    public function dossier(int $id, DossierUseCase $use): JsonResponse
    {
        return $this->responseData($use->voir($this->acteur(), $id));
    }

    #[Route('/agents/{id}/evenements', name: 'api_personnel_evenement_add', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::PERSONNEL, PermissionAction::CREER)]
    public function ajouterEvenement(int $id, #[MapRequestPayload] EvenementRequest $demande, DossierUseCase $use): JsonResponse
    {
        return $this->responseCreated($use->ajouter($id, $demande));
    }

    #[Route('/evenements/{id}', name: 'api_personnel_evenement_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[RequiresPermission(ModuleCode::PERSONNEL, PermissionAction::CREER)]
    public function retirerEvenement(int $id, DossierUseCase $use): JsonResponse
    {
        $use->retirer($id);

        return $this->responseEmpty();
    }

    /** Bandeau « mises à jour de profil en attente » : ?statut=EN_ATTENTE|VALIDEE|REFUSEE. */
    #[Route('/demandes-profil', name: 'api_personnel_demandes', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::PERSONNEL, PermissionAction::VALIDER)]
    public function demandes(Request $request, DemandeProfilUseCase $use): JsonResponse
    {
        return $this->responseData($use->lister(StatutDemandeProfil::tryFrom($request->query->getString('statut', 'EN_ATTENTE'))));
    }

    #[Route('/demandes-profil/{id}/valider', name: 'api_personnel_demande_valider', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::PERSONNEL, PermissionAction::VALIDER)]
    public function valider(int $id, DemandeProfilUseCase $use): JsonResponse
    {
        return $this->responseData($use->valider($id, $this->acteur()));
    }

    #[Route('/demandes-profil/{id}/refuser', name: 'api_personnel_demande_refuser', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::PERSONNEL, PermissionAction::VALIDER)]
    public function refuser(int $id, #[MapRequestPayload] RefusRequest $demande, DemandeProfilUseCase $use): JsonResponse
    {
        return $this->responseData($use->refuser($id, $demande->motif, $this->acteur()));
    }

    /** Filtres : ?q, ?statut=EN_COURS|CLOS, ?uniteId. */
    #[Route('/stagiaires', name: 'api_personnel_stage_index', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::PERSONNEL, PermissionAction::LIRE)]
    public function stagiaires(Request $request, StageUseCase $use): JsonResponse
    {
        $q = $request->query;

        return $this->responsePage($use->lister($this->acteur(), PageRequest::fromRequest($request), $q->get('q'), StatutStage::tryFrom($q->getString('statut')), $q->has('uniteId') ? $q->getInt('uniteId') : null));
    }

    /** Le stagiaire n'a pas la lecture du module : il consulte son stage ici. */
    #[Route('/stagiaires/{id}', name: 'api_personnel_stage_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function stage(int $id, StageUseCase $use): JsonResponse
    {
        return $this->responseData($use->voir($this->acteur(), $id));
    }

    #[Route('/stagiaires', name: 'api_personnel_stage_create', methods: ['POST'])]
    #[RequiresPermission(ModuleCode::PERSONNEL, PermissionAction::CREER)]
    public function accueillir(#[MapRequestPayload] SaveStageRequest $demande, StageUseCase $use): JsonResponse
    {
        return $this->responseCreated($use->enregistrer(null, $demande));
    }

    #[Route('/stagiaires/{id}', name: 'api_personnel_stage_update', requirements: ['id' => '\d+'], methods: ['PUT', 'PATCH'])]
    #[RequiresPermission(ModuleCode::PERSONNEL, PermissionAction::CREER)]
    public function modifierStage(int $id, #[MapRequestPayload] SaveStageRequest $demande, StageUseCase $use): JsonResponse
    {
        return $this->responseData($use->enregistrer($id, $demande));
    }

    /** Dépôt du rapport de stage : par le stagiaire, ou pour lui par les ressources humaines. */
    #[Route('/stagiaires/{id}/rapport', name: 'api_personnel_stage_rapport', requirements: ['id' => '\d+'], methods: ['PUT'])]
    public function rapport(int $id, #[MapRequestPayload] RapportStageRequest $demande, StageUseCase $use): JsonResponse
    {
        return $this->responseData($use->deposerRapport($this->acteur(), $id, $demande->fichierId));
    }

    #[Route('/stagiaires/{id}/cloturer', name: 'api_personnel_stage_close', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::PERSONNEL, PermissionAction::CREER)]
    public function cloturer(int $id, StageUseCase $use): JsonResponse
    {
        return $this->responseData($use->cloturer($id));
    }
}
