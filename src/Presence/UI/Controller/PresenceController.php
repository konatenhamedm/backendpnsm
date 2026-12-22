<?php

namespace App\Presence\UI\Controller;

use App\Presence\Application\DTO\PointerRequest;
use App\Presence\Application\Service\AnalysePresenceService;
use App\Presence\Application\Service\CodeQrService;
use App\Presence\Application\Service\PointageService;
use App\Presence\Application\UseCase\ConsulterAbsencesUseCase;
use App\Security\Application\Service\DelegationService;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction;
use App\Security\Domain\Enum\RoleCode;
use App\Security\UI\Attribute\RequiresPermission;
use App\Shared\Domain\Exception\ForbiddenException;
use App\Shared\UI\Controller\ApiInterface;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

/**
 * M5 Présences : pointage, tableau du jour par pôle, taux de présence et d'activité.
 * Pointer ne demande qu'un dossier agent ; la consultation suit la matrice et la portée de l'utilisateur.
 */
#[Route('/presences')]
#[OA\Tag(name: 'Présences')]
class PresenceController extends ApiInterface
{
    #[Route('/pointer', name: 'api_presence_pointer', methods: ['POST'])]
    public function pointer(Request $request, #[MapRequestPayload] PointerRequest $demande, PointageService $service): JsonResponse
    {
        $pointage = $service->pointer($this->acteur(), $demande, $request->getClientIp());

        return $this->responseData([
            'sens' => $demande->sens->value, 'mode' => $pointage->getMode()->value, 'source' => $pointage->getSource()->value,
            'arrivee' => $pointage->getArriveeAt()->format('H:i'), 'depart' => $pointage->getDepartAt()?->format('H:i'),
            'enRetard' => $service->enRetard($pointage),
        ]);
    }

    #[Route('/moi', name: 'api_presence_moi', methods: ['GET'])]
    public function moi(Request $request, ConsulterAbsencesUseCase $use): JsonResponse
    {
        return $this->responseData($use->moi($this->acteur(), $request->query->has('annee') ? $request->query->getInt('annee') : null));
    }

    #[Route('/jour', name: 'api_presence_jour', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::PRESENCES, PermissionAction::LIRE)]
    public function jour(Request $request, AnalysePresenceService $analyse): JsonResponse
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $request->query->getString('date')) ?: new \DateTimeImmutable('today');

        return $this->responseData($analyse->tableauDuJour($this->acteur(), $date));
    }

    /** ?periode=semaine | 5_jours | depuis_debut */
    #[Route('/taux', name: 'api_presence_taux', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::PRESENCES, PermissionAction::LIRE)]
    public function taux(Request $request, AnalysePresenceService $analyse): JsonResponse
    {
        return $this->responseData($analyse->taux($this->acteur(), $request->query->getString('periode', 'semaine')));
    }

    /** Code du jour à afficher en QR à l'entrée : accueil, RH, Directeur, administrateur. */
    #[Route('/qr', name: 'api_presence_qr', methods: ['GET'])]
    public function qr(CodeQrService $qr, DelegationService $delegations): JsonResponse
    {
        $delegations->aUnDesRoles($this->acteur(), [RoleCode::SECR_ACCUEIL, RoleCode::RH, RoleCode::DIRECTEUR, RoleCode::ADMIN]) || throw new ForbiddenException();
        $jour = new \DateTimeImmutable('today');

        return $this->responseData(['date' => $jour->format('Y-m-d'), 'code' => $qr->pour($jour)]);
    }
}
