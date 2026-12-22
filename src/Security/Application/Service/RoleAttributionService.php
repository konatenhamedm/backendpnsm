<?php

namespace App\Security\Application\Service;

use App\Organisation\Domain\Repository\UniteRepositoryInterface;
use App\Security\Application\DTO\Utilisateur\RoleAttributionRequest;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Entity\UtilisateurRole;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction;
use App\Security\Domain\Enum\Perimetre;
use App\Security\Domain\Enum\RoleCode;
use App\Security\Domain\Repository\RoleRepositoryInterface;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\ForbiddenException;

/**
 * Construit les attributions de rôles d'un compte en appliquant les règles de délégation :
 * le secrétariat central et les RH n'attribuent que Agent et Stagiaire, l'administrateur attribue tout.
 */
class RoleAttributionService
{
    public function __construct(
        private readonly RoleRepositoryInterface $roles,
        private readonly PermissionChecker $permissions,
        private readonly UniteRepositoryInterface $unites,
    ) {
    }

    /**
     * @param list<RoleAttributionRequest> $demandes
     *
     * @return list<UtilisateurRole>
     */
    public function construire(Utilisateur $cible, array $demandes, Utilisateur $acteur): array
    {
        $demandes = $this->avecRoleDeBase($demandes);
        $delegationSeule = !$this->permissions->peut($acteur, ModuleCode::ADMINISTRATION, PermissionAction::PARAMETRER);

        $attributions = [];
        foreach ($demandes as $demande) {
            if ($delegationSeule && !\in_array($demande->role, RoleCode::attribuablesParDelegation(), true)) {
                throw new ForbiddenException(sprintf('Le rôle « %s » ne peut être attribué que par l\'administrateur.', $demande->role->label()));
            }

            $role = $this->roles->findOneByCode($demande->role)
                ?? throw new DomainException(sprintf('Rôle inconnu : %s.', $demande->role->value));
            if ($demande->uniteId !== null && $demande->role->perimetre() !== Perimetre::POLE) {
                throw new DomainException('Une unité ne se précise que pour un rôle de pôle.');
            }
            $unite = $demande->uniteId !== null ? $this->unites->getById($demande->uniteId) : null;
            $attributions[] = new UtilisateurRole($cible, $role, $demande->dateDebut, $demande->dateFin, $unite);
        }

        return $attributions;
    }

    /**
     * Tout agent a le rôle de base « Agent » ; seul un stagiaire en est dispensé.
     *
     * @param list<RoleAttributionRequest> $demandes
     *
     * @return list<RoleAttributionRequest>
     */
    private function avecRoleDeBase(array $demandes): array
    {
        $codes = array_map(static fn (RoleAttributionRequest $d) => $d->role, $demandes);
        if (!in_array(RoleCode::AGENT, $codes, true) && !in_array(RoleCode::STAGIAIRE, $codes, true)) {
            $demandes[] = new RoleAttributionRequest(RoleCode::AGENT);
        }

        return $demandes;
    }
}
