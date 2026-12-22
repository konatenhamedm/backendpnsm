<?php

namespace App\Courrier\UI\Controller;

use App\Courrier\Application\DTO\EnregistrerCourrierRequest;
use App\Courrier\Application\DTO\ImporterMessageRequest;
use App\Courrier\Application\DTO\ImputerRequest;
use App\Courrier\Application\DTO\MotifRequest;
use App\Courrier\Application\DTO\PieceCourrierRequest;
use App\Courrier\Application\DTO\RedigerDepartRequest;
use App\Courrier\Application\DTO\ReimputerRequest;
use App\Courrier\Application\DTO\ReponseRequest;
use App\Courrier\Application\UseCase\ActionCourrierUseCase;
use App\Courrier\Application\UseCase\EnregistrerCourrierUseCase;
use App\Courrier\Application\UseCase\GetCourrierUseCase;
use App\Courrier\Application\UseCase\ImporterMessageUseCase;
use App\Courrier\Application\UseCase\ImputerCourrierUseCase;
use App\Courrier\Application\UseCase\ListCourriersUseCase;
use App\Courrier\Application\UseCase\PiecesCourrierUseCase;
use App\Courrier\Application\UseCase\SaveDepartUseCase;
use App\Courrier\Domain\Enum\PrioriteCourrier;
use App\Courrier\Domain\Enum\SourceCourrier;
use App\Courrier\Domain\Enum\StatutCourrier;
use App\Courrier\Domain\Model\FiltreCourrier;
use App\Fichier\Domain\Repository\FichierStorageInterface;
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
 * M3 Courrier. Les droits propres à chaque dossier (pilote, pôle, étape) sont vérifiés dans les use cases.
 */
#[Route('/courriers')]
#[OA\Tag(name: 'Courrier')]
class CourrierController extends ApiInterface
{
    private const ACTIONS = 'transmettre|prendre_en_charge|soumettre_visa|viser|rejeter|signer|cloturer|envoyer|archiver|classer|annuler';

    #[Route('', name: 'api_courrier_index', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::COURRIER, PermissionAction::LIRE)]
    public function index(Request $request, ListCourriersUseCase $liste): JsonResponse
    {
        $q = $request->query;
        $filtre = new FiltreCourrier(
            $q->getString('onglet', 'tous'),
            StatutCourrier::tryFrom($q->getString('statut')),
            PrioriteCourrier::tryFrom($q->getString('priorite')),
            SourceCourrier::tryFrom($q->getString('source')),
            $q->get('q'),
            \DateTimeImmutable::createFromFormat('!Y-m-d', $q->getString('du')) ?: null,
            \DateTimeImmutable::createFromFormat('!Y-m-d', $q->getString('au')) ?: null,
            $q->has('uniteId') ? $q->getInt('uniteId') : null,
        );

        return $this->responsePage($liste->execute($this->acteur(), PageRequest::fromRequest($request), $filtre));
    }

    #[Route('/{id}', name: 'api_courrier_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[RequiresPermission(ModuleCode::COURRIER, PermissionAction::LIRE)]
    public function show(int $id, GetCourrierUseCase $get): JsonResponse
    {
        return $this->responseData($get->execute($id, $this->acteur()));
    }

    #[Route('/{id}/scan', name: 'api_courrier_scan', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[RequiresPermission(ModuleCode::COURRIER, PermissionAction::LIRE)]
    public function scan(int $id, GetCourrierUseCase $get, FichierStorageInterface $storage): BinaryFileResponse
    {
        $fichier = $get->scan($id, $this->acteur());
        $reponse = new BinaryFileResponse($storage->cheminLisible($fichier->getChemin()));
        $reponse->headers->set('Content-Type', $fichier->getMime());
        $reponse->setContentDisposition(ResponseHeaderBag::DISPOSITION_INLINE, $fichier->getNomOriginal());

        return $reponse;
    }

    #[Route('/{id}/pieces', name: 'api_courrier_pieces', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[RequiresPermission(ModuleCode::COURRIER, PermissionAction::LIRE)]
    public function pieces(int $id, PiecesCourrierUseCase $use): JsonResponse
    {
        return $this->responseData($use->lister($id, $this->acteur()));
    }

    #[Route('/{id}/pieces', name: 'api_courrier_piece_add', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::COURRIER, PermissionAction::CREER)]
    public function deposerPiece(int $id, #[MapRequestPayload] PieceCourrierRequest $demande, PiecesCourrierUseCase $use): JsonResponse
    {
        return $this->responseData($use->deposer($id, $demande, $this->acteur()));
    }

    #[Route('/{id}/pieces/{pieceId}', name: 'api_courrier_piece_show', requirements: ['id' => '\d+', 'pieceId' => '\d+'], methods: ['GET'])]
    #[RequiresPermission(ModuleCode::COURRIER, PermissionAction::LIRE)]
    public function piece(int $id, int $pieceId, PiecesCourrierUseCase $use, FichierStorageInterface $storage): BinaryFileResponse
    {
        $fichier = $use->fichier($id, $pieceId, $this->acteur());
        $reponse = new BinaryFileResponse($storage->cheminLisible($fichier->getChemin()));
        $reponse->headers->set('Content-Type', $fichier->getMime());
        $reponse->setContentDisposition(ResponseHeaderBag::DISPOSITION_INLINE, $fichier->getNomOriginal());

        return $reponse;
    }

    #[Route('', name: 'api_courrier_create', methods: ['POST'])]
    #[RequiresPermission(ModuleCode::COURRIER, PermissionAction::CREER)]
    public function create(#[MapRequestPayload] EnregistrerCourrierRequest $demande, EnregistrerCourrierUseCase $enregistrer): JsonResponse
    {
        return $this->responseCreated($enregistrer->execute($demande, $this->acteur()));
    }

    #[Route('/import', name: 'api_courrier_import', methods: ['POST'])]
    #[RequiresPermission(ModuleCode::COURRIER, PermissionAction::CREER)]
    public function importer(#[MapRequestPayload] ImporterMessageRequest $demande, ImporterMessageUseCase $importer): JsonResponse
    {
        return $this->responseCreated($importer->execute($demande, $this->acteur()));
    }

    #[Route('/depart', name: 'api_courrier_depart_create', methods: ['POST'])]
    #[RequiresPermission(ModuleCode::COURRIER, PermissionAction::CREER)]
    public function createDepart(#[MapRequestPayload] RedigerDepartRequest $demande, SaveDepartUseCase $save): JsonResponse
    {
        return $this->responseCreated($save->execute(null, $demande, $this->acteur()));
    }

    #[Route('/depart/{id}', name: 'api_courrier_depart_update', requirements: ['id' => '\d+'], methods: ['PUT'])]
    #[RequiresPermission(ModuleCode::COURRIER, PermissionAction::CREER)]
    public function updateDepart(int $id, #[MapRequestPayload] RedigerDepartRequest $demande, SaveDepartUseCase $save): JsonResponse
    {
        return $this->responseData($save->execute($id, $demande, $this->acteur()));
    }

    #[Route('/{id}/imputer', name: 'api_courrier_imputer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function imputer(int $id, #[MapRequestPayload] ImputerRequest $demande, ImputerCourrierUseCase $imputation): JsonResponse
    {
        return $this->responseData($imputation->imputer($id, $demande, $this->acteur()));
    }

    #[Route('/{id}/reimputer', name: 'api_courrier_reimputer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function reimputer(int $id, #[MapRequestPayload] ReimputerRequest $demande, ImputerCourrierUseCase $imputation): JsonResponse
    {
        return $this->responseData($imputation->reimputer($id, $demande, $this->acteur()));
    }

    #[Route('/{id}/accuser-reception', name: 'api_courrier_accuse', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function accuserReception(int $id, ImputerCourrierUseCase $imputation): JsonResponse
    {
        return $this->responseData($imputation->accuserReception($id, $this->acteur()));
    }

    #[Route('/{id}/reponse', name: 'api_courrier_reponse', requirements: ['id' => '\d+'], methods: ['PUT'])]
    public function repondre(int $id, #[MapRequestPayload] ReponseRequest $demande, ActionCourrierUseCase $action): JsonResponse
    {
        return $this->responseData($action->repondre($id, $demande, $this->acteur()));
    }

    /** Action du circuit : les boutons proposés par la fiche viennent de « actions » dans sa réponse. */
    #[Route('/{id}/actions/{action}', name: 'api_courrier_action', requirements: ['id' => '\d+', 'action' => self::ACTIONS], methods: ['POST'])]
    public function action(int $id, string $action, ActionCourrierUseCase $use, Request $request): JsonResponse
    {
        $motif = $request->getContent() !== '' ? ($request->toArray()['motif'] ?? null) : null;

        return $this->responseData($use->execute($id, $action, $this->acteur(), \is_string($motif) ? $motif : null));
    }
}
