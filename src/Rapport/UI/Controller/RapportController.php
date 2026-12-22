<?php

namespace App\Rapport\UI\Controller;

use App\Rapport\Application\DTO\SaveRapportRequest;
use App\Rapport\Application\UseCase\ActionRapportUseCase;
use App\Rapport\Application\UseCase\ConsulterRapportsUseCase;
use App\Rapport\Application\UseCase\SaveRapportUseCase;
use App\Rapport\Domain\Enum\StatutRapport;
use App\Rapport\Domain\Model\FiltreRapport;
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
 * M7 Rapports d'activité : rédaction sur canevas, circuit de validation, consolidation, contrôle, décision du Directeur.
 * Les droits propres à chaque rapport (rédacteur, pôle) sont vérifiés dans les use cases.
 */
#[Route('/rapports')]
#[OA\Tag(name: 'Rapports')]
class RapportController extends ApiInterface
{
    private const ACTIONS = 'soumettre|valider_pole|renvoyer|consolider|renvoyer_au_pole|controler|valider|rejeter_vers_brouillon|rejeter_vers_pole|rejeter_vers_consolide|archiver';

    /** Onglets : tous, mes_rapports, a_traiter. */
    #[Route('', name: 'api_rapport_index', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::RAPPORTS, PermissionAction::LIRE)]
    public function index(Request $request, ConsulterRapportsUseCase $use): JsonResponse
    {
        $q = $request->query;
        $filtre = new FiltreRapport(
            $q->getString('onglet', 'tous'), StatutRapport::tryFrom($q->getString('statut')), $q->get('type'), $q->has('uniteId') ? $q->getInt('uniteId') : null, $q->get('q'),
        );

        return $this->responsePage($use->lister($this->acteur(), PageRequest::fromRequest($request), $filtre));
    }

    #[Route('/echeancier', name: 'api_rapport_echeancier', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::RAPPORTS, PermissionAction::LIRE)]
    public function echeancier(ConsulterRapportsUseCase $use): JsonResponse
    {
        return $this->responseData($use->echeancier($this->acteur()));
    }

    #[Route('/{id}', name: 'api_rapport_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[RequiresPermission(ModuleCode::RAPPORTS, PermissionAction::LIRE)]
    public function show(int $id, ConsulterRapportsUseCase $use): JsonResponse
    {
        return $this->responseData($use->voir($id, $this->acteur()));
    }

    #[Route('', name: 'api_rapport_create', methods: ['POST'])]
    #[RequiresPermission(ModuleCode::RAPPORTS, PermissionAction::CREER)]
    public function create(#[MapRequestPayload] SaveRapportRequest $demande, SaveRapportUseCase $save): JsonResponse
    {
        return $this->responseCreated($save->execute(null, $demande, $this->acteur()));
    }

    #[Route('/{id}', name: 'api_rapport_update', requirements: ['id' => '\d+'], methods: ['PUT'])]
    #[RequiresPermission(ModuleCode::RAPPORTS, PermissionAction::CREER)]
    public function update(int $id, #[MapRequestPayload] SaveRapportRequest $demande, SaveRapportUseCase $save): JsonResponse
    {
        return $this->responseData($save->execute($id, $demande, $this->acteur()));
    }

    /** Rapports de pôle validés dont la période recoupe celle de cette synthèse. */
    #[Route('/{id}/sources-possibles', name: 'api_rapport_sources', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[RequiresPermission(ModuleCode::RAPPORTS, PermissionAction::LIRE)]
    public function sources(int $id, ConsulterRapportsUseCase $use): JsonResponse
    {
        return $this->responseData($use->sourcesPossibles($id, $this->acteur()));
    }

    /** Différences avec la version précédente, ou avec `?avec=n`. */
    #[Route('/{id}/versions/{numero}/differences', name: 'api_rapport_diff', requirements: ['id' => '\d+', 'numero' => '\d+'], methods: ['GET'])]
    #[RequiresPermission(ModuleCode::RAPPORTS, PermissionAction::LIRE)]
    public function differences(int $id, int $numero, Request $request, ConsulterRapportsUseCase $use): JsonResponse
    {
        return $this->responseData($use->differences($id, $numero, $request->query->has('avec') ? $request->query->getInt('avec') : null, $this->acteur()));
    }

    /** La matrice se vérifie action par action dans RapportActionService (l'archiviste n'a que le droit d'archiver). */
    #[Route('/{id}/actions/{action}', name: 'api_rapport_action', requirements: ['id' => '\d+', 'action' => self::ACTIONS], methods: ['POST'])]
    public function action(int $id, string $action, Request $request, ActionRapportUseCase $use): JsonResponse
    {
        return $this->responseData($use->execute($id, $action, $this->acteur(), $request->getPayload()->get('motif')));
    }
}
