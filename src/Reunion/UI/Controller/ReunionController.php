<?php

namespace App\Reunion\UI\Controller;

use App\Reunion\Application\DTO\AvancerDecisionRequest;
use App\Reunion\Application\DTO\CompteRenduRequest;
use App\Reunion\Application\DTO\DecisionRequest;
use App\Reunion\Application\DTO\SaveReunionRequest;
use App\Reunion\Application\UseCase\ActionReunionUseCase;
use App\Reunion\Application\UseCase\ConsulterReunionsUseCase;
use App\Reunion\Application\UseCase\SaveReunionUseCase;
use App\Reunion\Domain\Enum\StatutReunion;
use App\Reunion\Domain\Model\FiltreReunion;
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
 * M6 Réunions et suivi des décisions. Les droits propres à chaque réunion (organisateur, Direction) sont vérifiés dans les use cases.
 */
#[Route('/reunions')]
#[OA\Tag(name: 'Réunions')]
class ReunionController extends ApiInterface
{
    /** Onglets : toutes, mes_reunions, a_venir ; ?du&au pour l'agenda. */
    #[Route('', name: 'api_reunion_index', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::REUNIONS, PermissionAction::LIRE)]
    public function index(Request $request, ConsulterReunionsUseCase $use): JsonResponse
    {
        $q = $request->query;
        $filtre = new FiltreReunion(
            $q->getString('onglet', 'toutes'), StatutReunion::tryFrom($q->getString('statut')), $q->get('type'),
            \DateTimeImmutable::createFromFormat('!Y-m-d', $q->getString('du')) ?: null, \DateTimeImmutable::createFromFormat('!Y-m-d', $q->getString('au')) ?: null, $q->get('q'),
        );

        return $this->responsePage($use->lister($this->acteur(), PageRequest::fromRequest($request), $filtre));
    }

    /** Onglet « Décisions » : ?onglet=toutes|en_retard|mes_decisions. */
    #[Route('/decisions', name: 'api_reunion_decisions', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::REUNIONS, PermissionAction::LIRE)]
    public function decisions(Request $request, ConsulterReunionsUseCase $use): JsonResponse
    {
        return $this->responsePage($use->decisions($this->acteur(), PageRequest::fromRequest($request), $request->query->getString('onglet', 'toutes')));
    }

    #[Route('/{id}', name: 'api_reunion_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[RequiresPermission(ModuleCode::REUNIONS, PermissionAction::LIRE)]
    public function show(int $id, ConsulterReunionsUseCase $use): JsonResponse
    {
        return $this->responseData($use->voir($id, $this->acteur()));
    }

    #[Route('', name: 'api_reunion_create', methods: ['POST'])]
    #[RequiresPermission(ModuleCode::REUNIONS, PermissionAction::CREER)]
    public function create(#[MapRequestPayload] SaveReunionRequest $demande, SaveReunionUseCase $save): JsonResponse
    {
        return $this->responseCreated($save->execute(null, $demande, $this->acteur()));
    }

    #[Route('/{id}', name: 'api_reunion_update', requirements: ['id' => '\d+'], methods: ['PUT'])]
    #[RequiresPermission(ModuleCode::REUNIONS, PermissionAction::CREER)]
    public function update(int $id, #[MapRequestPayload] SaveReunionRequest $demande, SaveReunionUseCase $save): JsonResponse
    {
        return $this->responseData($save->execute($id, $demande, $this->acteur()));
    }

    /** Étapes : convoquer, ouvrir, cloturer, annuler (motif ; `portee` SEULE ou SUIVANTES pour une série), valider_cr, renvoyer_cr (motif). */
    #[Route('/{id}/actions/{action}', name: 'api_reunion_action', requirements: ['id' => '\d+', 'action' => 'convoquer|ouvrir|cloturer|annuler|valider_cr|renvoyer_cr'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::REUNIONS, PermissionAction::LIRE)]
    public function action(int $id, string $action, Request $request, ActionReunionUseCase $use): JsonResponse
    {
        return $this->responseData($use->execute($id, $action, $this->acteur(), $request->getPayload()->get('motif'), $request->getPayload()->getString('portee', 'SEULE')));
    }

    #[Route('/{id}/compte-rendu', name: 'api_reunion_cr', requirements: ['id' => '\d+'], methods: ['PUT'])]
    #[RequiresPermission(ModuleCode::REUNIONS, PermissionAction::LIRE)]
    public function compteRendu(int $id, #[MapRequestPayload] CompteRenduRequest $demande, ActionReunionUseCase $use): JsonResponse
    {
        return $this->responseData($use->deposerCompteRendu($id, $demande, $this->acteur()));
    }

    #[Route('/{id}/decisions', name: 'api_reunion_decision_add', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::REUNIONS, PermissionAction::LIRE)]
    public function ajouterDecision(int $id, #[MapRequestPayload] DecisionRequest $demande, ActionReunionUseCase $use): JsonResponse
    {
        return $this->responseData($use->ajouterDecision($id, $demande, $this->acteur()), 201);
    }

    #[Route('/{id}/decisions/{decisionId}', name: 'api_reunion_decision_update', requirements: ['id' => '\d+', 'decisionId' => '\d+'], methods: ['PUT'])]
    #[RequiresPermission(ModuleCode::REUNIONS, PermissionAction::LIRE)]
    public function avancerDecision(int $id, int $decisionId, #[MapRequestPayload] AvancerDecisionRequest $demande, ActionReunionUseCase $use): JsonResponse
    {
        return $this->responseData($use->avancerDecision($id, $decisionId, $demande, $this->acteur()));
    }

    /** Code du QR de présence à afficher dans la salle (page publique /presence/{code}). */
    #[Route('/{id}/qr', name: 'api_reunion_qr', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[RequiresPermission(ModuleCode::REUNIONS, PermissionAction::LIRE)]
    public function qr(int $id, ConsulterReunionsUseCase $use): JsonResponse
    {
        return $this->responseData($use->qr($id, $this->acteur()));
    }
}
