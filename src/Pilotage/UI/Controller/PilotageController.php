<?php

namespace App\Pilotage\UI\Controller;

use App\Pilotage\Application\DTO\SignatureGroupeRequest;
use App\Pilotage\Application\UseCase\ParapheurUseCase;
use App\Pilotage\Application\UseCase\TableauDeBordUseCase;
use App\Shared\UI\Controller\ApiInterface;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Pilotage : blocs complémentaires du tableau de bord et parapheur.
 */
#[OA\Tag(name: 'Pilotage')]
class PilotageController extends ApiInterface
{
    #[Route('/tableau-de-bord', name: 'api_tableau_de_bord', methods: ['GET'])]
    public function tableauDeBord(TableauDeBordUseCase $use): JsonResponse
    {
        return $this->responseData($use->execute($this->acteur()));
    }

    /** ?type=courrier|mission|note-service|attestation|bon-commande|absence, ?etape=viser|signer. */
    #[Route('/parapheur', name: 'api_parapheur_index', methods: ['GET'])]
    public function parapheur(Request $request, ParapheurUseCase $use): JsonResponse
    {
        return $this->responseData($use->lister($this->acteur(), $request->query->get('type'), $request->query->get('etape')));
    }

    #[Route('/parapheur/{type}/{id}/actions/{action}', name: 'api_parapheur_action', requirements: ['type' => 'courrier|mission|note-service|attestation|bon-commande|absence', 'id' => '\d+'], methods: ['POST'])]
    public function agir(string $type, int $id, string $action, Request $request, ParapheurUseCase $use): JsonResponse
    {
        $corps = $request->getContent() === '' ? [] : $request->toArray();
        $use->agir($this->acteur(), $type, $id, $action, $corps['motif'] ?? null);

        return $this->responseEmpty();
    }

    #[Route('/parapheur/signature-groupee', name: 'api_parapheur_groupe', methods: ['POST'])]
    public function signatureGroupee(#[MapRequestPayload] SignatureGroupeRequest $demande, ParapheurUseCase $use): JsonResponse
    {
        return $this->responseData($use->signerGroupe($this->acteur(), $demande->documents));
    }
}
