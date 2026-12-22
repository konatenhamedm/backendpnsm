<?php

namespace App\Accueil\UI\Controller;

use App\Accueil\Application\DTO\AnnoncerVisiteurRequest;
use App\Accueil\Application\DTO\ReponseVisiteurRequest;
use App\Accueil\Application\UseCase\RegistreVisiteursUseCase;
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
 * Accueil : registre des visiteurs et indicateurs du jour.
 */
#[Route('/accueil')]
#[OA\Tag(name: 'Accueil')]
class AccueilController extends ApiInterface
{
    /** Filtres : ?onglet=jour|en_attente|presents|registre, ?q, ?du, ?au (AAAA-MM-JJ). */
    #[Route('/visiteurs', name: 'api_accueil_visiteurs', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::ACCUEIL, PermissionAction::LIRE)]
    public function index(Request $request, RegistreVisiteursUseCase $use): JsonResponse
    {
        $q = $request->query;
        $date = static fn (?string $v) => $v ? new \DateTimeImmutable($v) : null;

        return $this->responsePage($use->lister(PageRequest::fromRequest($request), $q->get('onglet', 'jour'), $q->get('q'), $date($q->get('du')), $date($q->get('au'))));
    }

    #[Route('/indicateurs', name: 'api_accueil_indicateurs', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::ACCUEIL, PermissionAction::LIRE)]
    public function indicateurs(RegistreVisiteursUseCase $use): JsonResponse
    {
        return $this->responseData($use->indicateurs());
    }

    /** ?du et ?au (AAAA-MM-JJ, défaut : les 30 derniers jours). */
    #[Route('/statistiques', name: 'api_accueil_statistiques', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::ACCUEIL, PermissionAction::LIRE)]
    public function statistiques(Request $request, RegistreVisiteursUseCase $use): JsonResponse
    {
        $q = $request->query;

        return $this->responseData($use->statistiques(new \DateTimeImmutable($q->get('du') ?: '-30 days'), new \DateTimeImmutable($q->get('au') ?: 'today')));
    }

    #[Route('/visiteurs', name: 'api_accueil_annoncer', methods: ['POST'])]
    #[RequiresPermission(ModuleCode::ACCUEIL, PermissionAction::CREER)]
    public function annoncer(#[MapRequestPayload] AnnoncerVisiteurRequest $demande, RegistreVisiteursUseCase $use): JsonResponse
    {
        return $this->responseCreated($use->annoncer($demande, $this->acteur()));
    }

    /** Réponse de la personne visée : à faire monter ou patienter. */
    #[Route('/visiteurs/{id}/reponse', name: 'api_accueil_reponse', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function repondre(int $id, #[MapRequestPayload] ReponseVisiteurRequest $demande, RegistreVisiteursUseCase $use): JsonResponse
    {
        return $this->responseData($use->repondre($id, $demande, $this->acteur()));
    }

    #[Route('/visiteurs/{id}/depart', name: 'api_accueil_depart', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::ACCUEIL, PermissionAction::CREER)]
    public function depart(int $id, RegistreVisiteursUseCase $use): JsonResponse
    {
        return $this->responseData($use->noterDepart($id));
    }
}
