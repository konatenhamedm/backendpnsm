<?php

namespace App\Security\Application\Service;

use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction;
use App\Security\Domain\Repository\RolePermissionRepositoryInterface;

/**
 * Répond à la question de droits de la plateforme : « ce compte peut-il faire cette action
 * dans ce module ? », selon la matrice rôle × module × action.
 *
 * Un compte en délégation reçoit en plus les droits « intérim » (*) de ses rôles et
 * les actions délégables (traiter, imputer, valider, signer) de ses délégants.
 * Les règles propres à un dossier (pilote, pôle, étape) s'ajoutent côté module.
 */
class PermissionChecker
{
    /** @var array<int, array<string, list<string>>> */
    private array $cache = [];

    public function __construct(
        private readonly RolePermissionRepositoryInterface $permissions,
        private readonly DelegationService $delegations,
    ) {
    }

    public function peut(Utilisateur $utilisateur, ModuleCode $module, PermissionAction $action): bool
    {
        return \in_array($action->value, $this->matricePour($utilisateur)[$module->value] ?? [], true);
    }

    /**
     * Actions permises par module, pour que l'interface adapte menus et boutons.
     *
     * @return array<string, list<string>> code module => lettres d'actions
     */
    public function matricePour(Utilisateur $utilisateur): array
    {
        return $this->cache[$utilisateur->getId()] ??= $this->calculer($utilisateur);
    }

    /**
     * Le parapheur n'est proposé qu'à ceux qui peuvent valider ou signer quelque chose.
     */
    public function accedeAuParapheur(Utilisateur $utilisateur): bool
    {
        foreach ($this->matricePour($utilisateur) as $actions) {
            if (array_intersect($actions, [PermissionAction::VALIDER->value, PermissionAction::SIGNER->value]) !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * Un compte ne délègue que ce qu'il peut faire : au moins une action délégable.
     */
    public function peutDeleguer(Utilisateur $utilisateur): bool
    {
        $delegables = array_map(static fn (PermissionAction $a) => $a->value, PermissionAction::delegables());
        foreach ($this->matricePour($utilisateur) as $actions) {
            if (array_intersect($actions, $delegables) !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, list<string>>
     */
    private function calculer(Utilisateur $utilisateur): array
    {
        $delegants = $this->delegations->delegantsActifs($utilisateur);
        $resultat = [];

        $this->accumuler($resultat, $utilisateur->getRolesEffectifs(), $delegants !== [], PermissionAction::cases());
        foreach ($delegants as $delegant) {
            $this->accumuler($resultat, $delegant->getRolesEffectifs(), false, PermissionAction::delegables());
        }

        return array_map(array_values(...), $resultat);
    }

    /**
     * @param array<string, array<string, string>> $resultat
     * @param list<\App\Security\Domain\Entity\Role> $roles
     * @param list<PermissionAction> $actionsRetenues
     */
    private function accumuler(array &$resultat, array $roles, bool $interim, array $actionsRetenues): void
    {
        foreach ($this->permissions->findForRoles($roles) as $case) {
            foreach ($actionsRetenues as $action) {
                if ($case->autorise($action, $interim)) {
                    $resultat[$case->getModule()->getCode()->value][$action->value] = $action->value;
                }
            }
        }
    }
}
