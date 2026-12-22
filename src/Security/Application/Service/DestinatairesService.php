<?php

namespace App\Security\Application\Service;

use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\RoleCode;
use App\Security\Domain\Repository\DelegationRepositoryInterface;
use App\Security\Domain\Repository\UtilisateurRepositoryInterface;

/**
 * Qui prévenir pour un rôle : les titulaires, et ceux qui les remplacent aujourd'hui par délégation.
 */
class DestinatairesService
{
    public function __construct(
        private readonly UtilisateurRepositoryInterface $utilisateurs,
        private readonly DelegationRepositoryInterface $delegations,
    ) {
    }

    /**
     * @param list<RoleCode> $roles
     *
     * @return list<Utilisateur>
     */
    public function pourRoles(array $roles): array
    {
        $titulaires = $this->utilisateurs->findActifsParRoles($roles);
        $delegues = array_map(
            static fn ($d) => $d->getDelegue(),
            array_filter($this->delegations->findParDelegants($titulaires), static fn ($d) => $d->estEffective()),
        );

        return array_values(array_unique([...$titulaires, ...$delegues], SORT_REGULAR));
    }
}
