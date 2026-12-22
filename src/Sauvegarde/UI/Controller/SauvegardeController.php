<?php

namespace App\Sauvegarde\UI\Controller;

use App\Sauvegarde\Application\Service\SauvegardeService;
use App\Security\Application\Service\AuditLogger;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction;
use App\Security\UI\Attribute\RequiresPermission;
use App\Shared\UI\Controller\ApiInterface;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Sauvegardes : consultation, déclenchement manuel et contrôle d'intégrité. Aucun téléchargement par l'API : les copies contiennent toutes les données personnelles.
 */
#[Route('/administration/sauvegardes')]
#[OA\Tag(name: 'Sauvegardes')]
class SauvegardeController extends ApiInterface
{
    #[Route('', name: 'api_sauvegarde_index', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::LIRE)]
    public function index(SauvegardeService $sauvegardes): JsonResponse
    {
        return $this->responseData($sauvegardes->lister());
    }

    #[Route('', name: 'api_sauvegarde_run', methods: ['POST'])]
    #[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::PARAMETRER)]
    public function lancer(SauvegardeService $sauvegardes, AuditLogger $audit): JsonResponse
    {
        $m = $sauvegardes->sauvegarder();
        $audit->log('sauvegarde.manuelle', 'Sauvegarde', null, ['nom' => $m['nom']]);

        return $this->responseCreated($m);
    }

    #[Route('/{nom}/verification', name: 'api_sauvegarde_verify', requirements: ['nom' => '\d{8}_\d{6}'], methods: ['GET'])]
    #[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::LIRE)]
    public function verifier(string $nom, SauvegardeService $sauvegardes): JsonResponse
    {
        return $this->responseData($sauvegardes->verifier($nom));
    }
}
