<?php

namespace App\Mission\UI\Controller;

use App\Fichier\Domain\Repository\FichierStorageInterface;
use App\Mission\Application\DTO\PieceRequest;
use App\Mission\Application\DTO\RapportRequest;
use App\Mission\Application\DTO\SaveMissionRequest;
use App\Mission\Application\UseCase\ActionMissionUseCase;
use App\Mission\Application\UseCase\ConsulterMissionsUseCase;
use App\Mission\Application\UseCase\SaveMissionUseCase;
use App\Mission\Domain\Enum\StatutMission;
use App\Mission\Domain\Enum\TypeMission;
use App\Mission\Domain\Model\FiltreMission;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction;
use App\Security\UI\Attribute\RequiresPermission;
use App\Shared\Application\Service\PageRequest;
use App\Shared\UI\Controller\ApiInterface;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

/**
 * M4 Missions et ateliers. Les droits propres à chaque mission (demandeur, pôle, équipe) sont vérifiés dans les use cases.
 */
#[Route('/missions')]
#[OA\Tag(name: 'Missions')]
class MissionController extends ApiInterface
{
    private const ACTIONS = 'soumettre|valider|rejeter|signer|valider_rapport|renvoyer_rapport|annuler';

    /** Liste et calendrier : ?du=2026-12-14&au=2026-12-20 limite aux missions qui chevauchent la période. */
    #[Route('', name: 'api_mission_index', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::MISSIONS, PermissionAction::LIRE)]
    public function index(Request $request, ConsulterMissionsUseCase $use): JsonResponse
    {
        $q = $request->query;
        $filtre = new FiltreMission(
            $q->getString('onglet', 'tous'),
            StatutMission::tryFrom($q->getString('statut')),
            TypeMission::tryFrom($q->getString('type')),
            $q->has('uniteId') ? $q->getInt('uniteId') : null,
            $q->get('q'),
            \DateTimeImmutable::createFromFormat('!Y-m-d', $q->getString('du')) ?: null,
            \DateTimeImmutable::createFromFormat('!Y-m-d', $q->getString('au')) ?: null,
        );

        return $this->responsePage($use->lister($this->acteur(), PageRequest::fromRequest($request), $filtre));
    }

    #[Route('/barometre', name: 'api_mission_barometre', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::MISSIONS, PermissionAction::LIRE)]
    public function barometre(ConsulterMissionsUseCase $use): JsonResponse
    {
        return $this->responseData($use->barometre($this->acteur()));
    }

    #[Route('/{id}', name: 'api_mission_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[RequiresPermission(ModuleCode::MISSIONS, PermissionAction::LIRE)]
    public function show(int $id, ConsulterMissionsUseCase $use): JsonResponse
    {
        return $this->responseData($use->voir($id, $this->acteur()));
    }

    #[Route('', name: 'api_mission_create', methods: ['POST'])]
    #[RequiresPermission(ModuleCode::MISSIONS, PermissionAction::CREER)]
    public function create(#[MapRequestPayload] SaveMissionRequest $demande, SaveMissionUseCase $save): JsonResponse
    {
        return $this->responseCreated($save->execute(null, $demande, $this->acteur()));
    }

    #[Route('/{id}', name: 'api_mission_update', requirements: ['id' => '\d+'], methods: ['PUT'])]
    #[RequiresPermission(ModuleCode::MISSIONS, PermissionAction::CREER)]
    public function update(int $id, #[MapRequestPayload] SaveMissionRequest $demande, SaveMissionUseCase $save): JsonResponse
    {
        return $this->responseData($save->execute($id, $demande, $this->acteur()));
    }

    /** Action du circuit : les boutons de la fiche viennent de « actions » dans sa réponse. */
    #[Route('/{id}/actions/{action}', name: 'api_mission_action', requirements: ['id' => '\d+', 'action' => self::ACTIONS], methods: ['POST'])]
    public function action(int $id, string $action, Request $request, ActionMissionUseCase $use): JsonResponse
    {
        $motif = $request->getContent() !== '' ? ($request->toArray()['motif'] ?? null) : null;

        return $this->responseData($use->execute($id, $action, $this->acteur(), \is_string($motif) ? $motif : null));
    }

    #[Route('/{id}/rapport', name: 'api_mission_rapport', requirements: ['id' => '\d+'], methods: ['PUT'])]
    public function rapport(int $id, #[MapRequestPayload] RapportRequest $demande, ActionMissionUseCase $use): JsonResponse
    {
        return $this->responseData($use->deposerRapport($id, $demande, $this->acteur()));
    }

    #[Route('/{id}/pieces', name: 'api_mission_piece_add', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function ajouterPiece(int $id, #[MapRequestPayload] PieceRequest $demande, ActionMissionUseCase $use): JsonResponse
    {
        return $this->responseData($use->ajouterPiece($id, $demande, $this->acteur()));
    }

    #[Route('/{id}/pieces/{pieceId}', name: 'api_mission_piece_show', requirements: ['id' => '\d+', 'pieceId' => '\d+'], methods: ['GET'])]
    #[RequiresPermission(ModuleCode::MISSIONS, PermissionAction::LIRE)]
    public function piece(int $id, int $pieceId, ConsulterMissionsUseCase $use, FichierStorageInterface $storage): BinaryFileResponse
    {
        $fichier = $use->piece($id, $pieceId, $this->acteur());
        $reponse = new BinaryFileResponse($storage->cheminLisible($fichier->getChemin()));
        $reponse->headers->set('Content-Type', $fichier->getMime());
        $reponse->setContentDisposition(ResponseHeaderBag::DISPOSITION_INLINE, $fichier->getNomOriginal());

        return $reponse;
    }
}
