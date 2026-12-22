<?php

namespace App\Security\UI\Controller;

use App\Security\Application\DTO\Delegation\CreateDelegationRequest;
use App\Security\Application\UseCase\Delegation\CreateDelegationUseCase;
use App\Security\Application\UseCase\Delegation\ListDelegationsUseCase;
use App\Security\Application\UseCase\Delegation\RevokeDelegationUseCase;
use App\Shared\UI\Controller\ApiInterface;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/security/delegations')]
#[OA\Tag(name: 'Délégations')]
class DelegationController extends ApiInterface
{
    #[Route('', name: 'api_security_delegation_index', methods: ['GET'])]
    public function index(ListDelegationsUseCase $liste): JsonResponse
    {
        return $this->responseData($liste->execute($this->acteur()));
    }

    #[Route('', name: 'api_security_delegation_create', methods: ['POST'])]
    public function create(#[MapRequestPayload] CreateDelegationRequest $demande, CreateDelegationUseCase $create): JsonResponse
    {
        return $this->responseCreated($create->execute($demande, $this->acteur()));
    }

    #[Route('/{id}', name: 'api_security_delegation_revoke', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function revoke(int $id, RevokeDelegationUseCase $revoke): JsonResponse
    {
        $revoke->execute($id, $this->acteur());

        return $this->responseEmpty();
    }
}
