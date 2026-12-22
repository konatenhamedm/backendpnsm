<?php

namespace App\Accueil\UI\Controller;

use App\Accueil\Application\DTO\ReporterRendezVousRequest;
use App\Accueil\Application\DTO\SaveRendezVousRequest;
use App\Accueil\Application\UseCase\AgendaUseCase;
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
 * Agenda : vues Directeur / moi / tous, rendez-vous et demandes du guichet.
 */
#[Route('/agenda')]
#[OA\Tag(name: 'Agenda')]
class AgendaController extends ApiInterface
{
    /** ?vue=directeur|moi|tous, ?debut et ?fin (AAAA-MM-JJ, défaut : la semaine en cours). */
    #[Route('', name: 'api_agenda_index', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::ACCUEIL, PermissionAction::LIRE)]
    public function index(Request $request, AgendaUseCase $use): JsonResponse
    {
        $q = $request->query;
        $debut = new \DateTimeImmutable($q->get('debut') ?: 'monday this week');
        $fin = new \DateTimeImmutable($q->get('fin') ?: 'sunday this week');

        return $this->responseData($use->lister($q->get('vue', 'directeur'), $debut->setTime(0, 0), $fin->setTime(23, 59, 59), $this->acteur()));
    }

    #[Route('/demandes', name: 'api_agenda_demandes', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::ACCUEIL, PermissionAction::LIRE)]
    public function demandes(AgendaUseCase $use): JsonResponse
    {
        return $this->responseData($use->demandes());
    }

    #[Route('', name: 'api_agenda_create', methods: ['POST'])]
    #[RequiresPermission(ModuleCode::ACCUEIL, PermissionAction::CREER)]
    public function create(#[MapRequestPayload] SaveRendezVousRequest $demande, AgendaUseCase $use): JsonResponse
    {
        return $this->responseCreated($use->creer($demande));
    }

    #[Route('/{id}', name: 'api_agenda_update', requirements: ['id' => '\d+'], methods: ['PUT', 'PATCH'])]
    #[RequiresPermission(ModuleCode::ACCUEIL, PermissionAction::CREER)]
    public function update(int $id, #[MapRequestPayload] SaveRendezVousRequest $demande, AgendaUseCase $use): JsonResponse
    {
        return $this->responseData($use->modifier($id, $demande));
    }

    #[Route('/{id}/actions/confirmer', name: 'api_agenda_confirmer', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::ACCUEIL, PermissionAction::CREER)]
    public function confirmer(int $id, AgendaUseCase $use): JsonResponse
    {
        return $this->responseData($use->confirmer($id));
    }

    #[Route('/{id}/actions/reporter', name: 'api_agenda_reporter', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::ACCUEIL, PermissionAction::CREER)]
    public function reporter(int $id, #[MapRequestPayload] ReporterRendezVousRequest $demande, AgendaUseCase $use): JsonResponse
    {
        return $this->responseData($use->reporter($id, $demande));
    }

    #[Route('/{id}/actions/honorer', name: 'api_agenda_honorer', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::ACCUEIL, PermissionAction::CREER)]
    public function honorer(int $id, AgendaUseCase $use): JsonResponse
    {
        return $this->responseData($use->cloturer($id, true));
    }

    #[Route('/{id}/actions/non-honore', name: 'api_agenda_non_honore', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::ACCUEIL, PermissionAction::CREER)]
    public function nonHonore(int $id, AgendaUseCase $use): JsonResponse
    {
        return $this->responseData($use->cloturer($id, false));
    }

    #[Route('/{id}/actions/annuler', name: 'api_agenda_annuler', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::ACCUEIL, PermissionAction::CREER)]
    public function annuler(int $id, AgendaUseCase $use): JsonResponse
    {
        return $this->responseData($use->annuler($id));
    }
}
