<?php

namespace App\Assistance\UI\Controller;

use App\Assistance\Application\UseCase\AssistanceUseCase;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction;
use App\Security\UI\Attribute\RequiresPermission;
use App\Shared\UI\Controller\ApiInterface;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Assistance : propose, ne décide jamais. Les droits sont ceux du dossier concerné (le use case lit le dossier avec le périmètre de l'agent).
 */
#[Route('/assistance')]
#[OA\Tag(name: 'Assistance')]
class AssistanceController extends ApiInterface
{
    #[Route('', name: 'api_assistance_etat', methods: ['GET'])]
    public function etat(AssistanceUseCase $use): JsonResponse
    {
        return $this->responseData($use->etat());
    }

    #[Route('/courriers/{id}/imputation', name: 'api_assistance_imputation', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::COURRIER, PermissionAction::LIRE)]
    public function imputation(int $id, AssistanceUseCase $use): JsonResponse
    {
        return $this->responseData($use->imputation($id, $this->acteur()));
    }

    #[Route('/courriers/{id}/reponse', name: 'api_assistance_reponse', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::COURRIER, PermissionAction::LIRE)]
    public function reponse(int $id, Request $request, AssistanceUseCase $use): JsonResponse
    {
        return $this->responseData($use->reponse($id, $request->getPayload()->get('consignes'), $this->acteur()));
    }

    /** Corps : { fichierId, confidentiel }. */
    #[Route('/courriers/lire-scan', name: 'api_assistance_scan', methods: ['POST'])]
    #[RequiresPermission(ModuleCode::COURRIER, PermissionAction::CREER)]
    public function lireScan(Request $request, AssistanceUseCase $use): JsonResponse
    {
        $p = $request->getPayload();

        return $this->responseData($use->lireScan((string) $p->get('fichierId'), $p->getBoolean('confidentiel'), $this->acteur()));
    }

    #[Route('/rapports/{id}/resume', name: 'api_assistance_resume_rapport', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::RAPPORTS, PermissionAction::LIRE)]
    public function resumeRapport(int $id, AssistanceUseCase $use): JsonResponse
    {
        return $this->responseData($use->resumeRapport($id, $this->acteur()));
    }
}
