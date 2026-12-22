<?php

namespace App\Presence\UI\Controller;

use App\Fichier\Domain\Repository\FichierStorageInterface;
use App\Presence\Application\DTO\AvisRequest;
use App\Presence\Application\DTO\DemanderAbsenceRequest;
use App\Presence\Application\UseCase\ConsulterAbsencesUseCase;
use App\Presence\Application\UseCase\DemanderAbsenceUseCase;
use App\Presence\Application\UseCase\TraiterAbsenceUseCase;
use App\Presence\Domain\Enum\StatutAbsence;
use App\Presence\Domain\Model\FiltreAbsence;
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
 * M5 Absences : congés, permissions, arrêts de travail. Chaque agent demande pour lui-même ;
 * les droits de chaque étape sont vérifiés par le circuit et par AbsenceActionService.
 */
#[Route('/absences')]
#[OA\Tag(name: 'Absences')]
class AbsenceController extends ApiInterface
{
    /** Onglets : mes_demandes, a_traiter, tous. */
    #[Route('', name: 'api_absence_index', methods: ['GET'])]
    public function index(Request $request, ConsulterAbsencesUseCase $use): JsonResponse
    {
        $filtre = new FiltreAbsence($request->query->getString('onglet', 'tous'), StatutAbsence::tryFrom($request->query->getString('statut')));

        return $this->responsePage($use->lister($this->acteur(), PageRequest::fromRequest($request), $filtre));
    }

    #[Route('/{id}', name: 'api_absence_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id, ConsulterAbsencesUseCase $use): JsonResponse
    {
        return $this->responseData($use->voir($id, $this->acteur()));
    }

    #[Route('', name: 'api_absence_create', methods: ['POST'])]
    public function create(#[MapRequestPayload] DemanderAbsenceRequest $demande, DemanderAbsenceUseCase $use): JsonResponse
    {
        return $this->responseCreated($use->execute($demande, $this->acteur()));
    }

    #[Route('/{id}/avis', name: 'api_absence_avis', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function avis(int $id, #[MapRequestPayload] AvisRequest $demande, TraiterAbsenceUseCase $use): JsonResponse
    {
        return $this->responseData($use->execute($id, 'avis', $this->acteur(), null, $demande));
    }

    #[Route('/{id}/actions/{action}', name: 'api_absence_action', requirements: ['id' => '\d+', 'action' => 'verifier|accorder|refuser|annuler'], methods: ['POST'])]
    public function action(int $id, string $action, Request $request, TraiterAbsenceUseCase $use): JsonResponse
    {
        return $this->responseData($use->execute($id, $action, $this->acteur(), $request->getPayload()->get('motif')));
    }

    #[Route('/{id}/justificatif', name: 'api_absence_justificatif', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function justificatif(int $id, ConsulterAbsencesUseCase $use, FichierStorageInterface $storage): BinaryFileResponse
    {
        $fichier = $use->justificatif($id, $this->acteur());
        $reponse = new BinaryFileResponse($storage->cheminLisible($fichier->getChemin()));
        $reponse->headers->set('Content-Type', $fichier->getMime());
        $reponse->setContentDisposition(ResponseHeaderBag::DISPOSITION_INLINE, $fichier->getNomOriginal());

        return $reponse;
    }
}
