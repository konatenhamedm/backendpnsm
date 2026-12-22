<?php

namespace App\Guichet\UI\Controller;

use App\Guichet\Application\DTO\EchangeRequest;
use App\Guichet\Application\DTO\ProposerRdvRequest;
use App\Guichet\Application\DTO\QualifierDemandeRequest;
use App\Guichet\Application\DTO\ReponseDemandeRequest;
use App\Guichet\Application\UseCase\GestionDemandesUseCase;
use App\Security\Domain\Entity\Utilisateur;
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
 * Demandes reçues par le guichet public, côté secrétariat.
 */
#[Route('/demandes')]
#[OA\Tag(name: 'Guichet (agents)')]
class DemandeController extends ApiInterface
{
    /** Filtres : ?statut, ?type, ?qualification, ?aQualifier=1, ?messageNonLu=1, ?enRetard=1, ?q. */
    #[Route('', name: 'api_demandes_index', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::GUICHET, PermissionAction::LIRE)]
    public function index(Request $request, GestionDemandesUseCase $use): JsonResponse
    {
        $q = $request->query;

        return $this->responsePage($use->lister(PageRequest::fromRequest($request), $q->get('statut'), $q->get('type'), $q->get('qualification'), $q->getBoolean('aQualifier'), $q->getBoolean('messageNonLu'), $q->getBoolean('enRetard'), $q->get('q')));
    }

    /** ?du et ?au (AAAA-MM-JJ) : demandes par type, statut, qualification, délai moyen de réponse. */
    #[Route('/statistiques', name: 'api_demandes_stats', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::GUICHET, PermissionAction::LIRE)]
    public function statistiques(Request $request, \App\Guichet\Application\UseCase\StatistiquesGuichetUseCase $use): JsonResponse
    {
        $date = static fn (?string $v) => $v ? new \DateTimeImmutable($v) : null;

        return $this->responseData($use->execute($date($request->query->get('du')), $date($request->query->get('au'))));
    }

    #[Route('/{id}', name: 'api_demandes_get', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[RequiresPermission(ModuleCode::GUICHET, PermissionAction::LIRE)]
    public function get(int $id, GestionDemandesUseCase $use): JsonResponse
    {
        return $this->responseData($use->get($id));
    }

    #[Route('/{id}/echanges', name: 'api_demandes_echanges', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[RequiresPermission(ModuleCode::GUICHET, PermissionAction::LIRE)]
    public function echanges(int $id, GestionDemandesUseCase $use): JsonResponse
    {
        return $this->responseData($use->echanges($id));
    }

    /** Message au demandeur : visible dans son suivi et envoyé par e-mail. */
    #[Route('/{id}/echanges', name: 'api_demandes_ecrire', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::GUICHET, PermissionAction::TRAITER)]
    public function ecrire(int $id, #[MapRequestPayload] EchangeRequest $message, GestionDemandesUseCase $use): JsonResponse
    {
        $agent = $this->getUser();

        return $this->responseCreated($use->ecrire($id, $message, $agent instanceof Utilisateur ? $agent->getNomComplet() : 'Secrétariat'));
    }

    #[Route('/{id}/actions/qualifier', name: 'api_demandes_qualifier', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::GUICHET, PermissionAction::TRAITER)]
    public function qualifier(int $id, #[MapRequestPayload] QualifierDemandeRequest $demande, GestionDemandesUseCase $use): JsonResponse
    {
        return $this->responseData($use->qualifier($id, $demande));
    }

    #[Route('/{id}/actions/proposer-rdv', name: 'api_demandes_rdv', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::GUICHET, PermissionAction::TRAITER)]
    public function proposerRdv(int $id, #[MapRequestPayload] ProposerRdvRequest $demande, GestionDemandesUseCase $use): JsonResponse
    {
        return $this->responseData($use->proposerRendezVous($id, $demande));
    }

    #[Route('/{id}/actions/repondre', name: 'api_demandes_repondre', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::GUICHET, PermissionAction::TRAITER)]
    public function repondre(int $id, #[MapRequestPayload] ReponseDemandeRequest $demande, GestionDemandesUseCase $use): JsonResponse
    {
        return $this->responseData($use->repondre($id, $demande));
    }

    #[Route('/{id}/actions/cloturer', name: 'api_demandes_cloturer', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::GUICHET, PermissionAction::TRAITER)]
    public function cloturer(int $id, GestionDemandesUseCase $use): JsonResponse
    {
        return $this->responseData($use->cloturer($id));
    }
}
