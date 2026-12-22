<?php

namespace App\Organisation\UI\Controller;

use App\Organisation\Application\DTO\Agent\SaveAgentRequest;
use App\Organisation\Application\UseCase\Agent\GetAgentUseCase;
use App\Organisation\Application\UseCase\Agent\ListAgentsUseCase;
use App\Organisation\Domain\Enum\Site;
use App\Organisation\Domain\Enum\StatutAgent;
use App\Organisation\Domain\Model\FiltreAgent;
use App\Organisation\Application\UseCase\Agent\SaveAgentUseCase;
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

#[Route('/organisation/agents')]
#[OA\Tag(name: 'Agents')]
class AgentController extends ApiInterface
{
    #[Route('', name: 'api_organisation_agent_index', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::PERSONNEL, PermissionAction::LIRE)]
    public function index(Request $request, ListAgentsUseCase $liste): JsonResponse
    {
        return $this->responsePage($liste->execute(
            $this->acteur(),
            PageRequest::fromRequest($request),
            new FiltreAgent(
                $request->query->get('q'), $request->query->has('uniteId') ? $request->query->getInt('uniteId') : null, StatutAgent::tryFrom($request->query->getString('statut')),
                $request->query->get('categorie'), Site::tryFrom($request->query->getString('site')),
            ),
        ));
    }

    /** « Mon dossier » : accessible à tout compte rattaché à un agent. */
    #[Route('/moi', name: 'api_organisation_agent_me', methods: ['GET'])]
    public function moi(GetAgentUseCase $get): JsonResponse
    {
        return $this->responseData($get->executeMonDossier($this->acteur()));
    }

    #[Route('/{id}', name: 'api_organisation_agent_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[RequiresPermission(ModuleCode::PERSONNEL, PermissionAction::LIRE)]
    public function show(int $id, GetAgentUseCase $get): JsonResponse
    {
        return $this->responseData($get->execute($this->acteur(), $id));
    }

    #[Route('', name: 'api_organisation_agent_create', methods: ['POST'])]
    #[RequiresPermission(ModuleCode::PERSONNEL, PermissionAction::CREER)]
    public function create(#[MapRequestPayload] SaveAgentRequest $demande, SaveAgentUseCase $save): JsonResponse
    {
        return $this->responseCreated($save->execute(null, $demande, $this->acteur()));
    }

    #[Route('/{id}', name: 'api_organisation_agent_update', requirements: ['id' => '\d+'], methods: ['PUT', 'PATCH'])]
    #[RequiresPermission(ModuleCode::PERSONNEL, PermissionAction::CREER)]
    public function update(int $id, #[MapRequestPayload] SaveAgentRequest $demande, SaveAgentUseCase $save): JsonResponse
    {
        return $this->responseData($save->execute($id, $demande, $this->acteur()));
    }
}
