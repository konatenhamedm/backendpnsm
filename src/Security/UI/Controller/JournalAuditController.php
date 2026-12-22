<?php

namespace App\Security\UI\Controller;

use App\Security\Application\UseCase\Audit\ListJournalAuditUseCase;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction;
use App\Security\UI\Attribute\RequiresPermission;
use App\Shared\Application\Service\PageRequest;
use App\Shared\UI\Controller\ApiInterface;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/security/journal-audit')]
#[OA\Tag(name: 'Journal d\'audit')]
class JournalAuditController extends ApiInterface
{
    #[Route('', name: 'api_security_audit_index', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::PARAMETRER)]
    public function index(Request $request, ListJournalAuditUseCase $journal): JsonResponse
    {
        return $this->responsePage($journal->execute(
            PageRequest::fromRequest($request),
            $request->query->get('q'),
            $request->query->get('utilisateur'),
        ));
    }
}
