<?php

namespace App\Security\Application\UseCase\Delegation;

use App\Security\Application\DTO\Delegation\DelegationResponse;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Repository\DelegationRepositoryInterface;

class ListDelegationsUseCase
{
    public function __construct(private readonly DelegationRepositoryInterface $delegations)
    {
    }

    /**
     * Délégations en cours ou à venir, données ou reçues par le compte connecté.
     *
     * @return list<DelegationResponse>
     */
    public function execute(Utilisateur $acteur): array
    {
        return array_map(DelegationResponse::from(...), $this->delegations->findOuvertesPour($acteur));
    }
}
