<?php

namespace App\Security\Application\Service;

use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\RoleCode;
use App\Security\Domain\Repository\DelegationRepositoryInterface;

/**
 * Qui agit pour qui, aujourd'hui : les délégants dont un compte tient la place.
 */
class DelegationService
{
    /** @var array<int, list<Utilisateur>> */
    private array $cache = [];

    public function __construct(private readonly DelegationRepositoryInterface $delegations)
    {
    }

    /**
     * @return list<Utilisateur>
     */
    public function delegantsActifs(Utilisateur $delegue): array
    {
        return $this->cache[$delegue->getId()] ??= array_values(array_map(
            static fn ($d) => $d->getDelegant(),
            array_filter($this->delegations->findPourDelegue($delegue), static fn ($d) => $d->estEffective()),
        ));
    }

    public function enInterim(Utilisateur $utilisateur): bool
    {
        return $this->delegantsActifs($utilisateur) !== [];
    }

    /**
     * Codes des rôles effectifs : les siens, puis ceux des délégants dont il tient la place.
     *
     * @return list<RoleCode>
     */
    public function codesRoles(Utilisateur $utilisateur): array
    {
        $codes = array_map(static fn ($r) => $r->getCode(), $utilisateur->getRolesEffectifs());
        foreach ($this->delegantsActifs($utilisateur) as $delegant) {
            $codes = [...$codes, ...array_map(static fn ($r) => $r->getCode(), $delegant->getRolesEffectifs())];
        }

        return array_values(array_unique($codes, SORT_REGULAR));
    }

    /**
     * @param list<RoleCode> $roles
     */
    public function aUnDesRoles(Utilisateur $utilisateur, array $roles): bool
    {
        return $this->intersecte($this->codesRoles($utilisateur), $roles);
    }

    /**
     * Délégant au nom duquel le compte agit, si ses propres rôles ne suffisent pas.
     *
     * @param list<RoleCode> $roles
     */
    public function delegantPour(Utilisateur $utilisateur, array $roles): ?Utilisateur
    {
        $siens = array_map(static fn ($r) => $r->getCode(), $utilisateur->getRolesEffectifs());
        if ($this->intersecte($siens, $roles)) {
            return null;
        }
        foreach ($this->delegantsActifs($utilisateur) as $delegant) {
            if ($this->intersecte(array_map(static fn ($r) => $r->getCode(), $delegant->getRolesEffectifs()), $roles)) {
                return $delegant;
            }
        }

        return null;
    }

    /**
     * @param list<RoleCode> $a
     * @param list<RoleCode> $b
     */
    private function intersecte(array $a, array $b): bool
    {
        foreach ($a as $code) {
            if (\in_array($code, $b, true)) {
                return true;
            }
        }

        return false;
    }
}
