<?php

namespace App\Security\Application\Service;

use App\Security\Domain\Entity\Module;
use App\Security\Domain\Entity\Role;
use App\Security\Domain\Entity\RolePermission;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\RoleCode;
use App\Security\Domain\Repository\ModuleRepositoryInterface;
use App\Security\Domain\Repository\RolePermissionRepositoryInterface;
use App\Security\Domain\Repository\RoleRepositoryInterface;
use App\Security\Domain\Service\DefaultPermissionMatrix;

/**
 * Charge les rôles, les modules et la matrice par défaut. Idempotent : on peut le relancer
 * sans écraser les droits déjà modifiés, sauf demande explicite de réinitialisation.
 */
class SecuritySeeder
{
    public function __construct(
        private readonly RoleRepositoryInterface $roles,
        private readonly ModuleRepositoryInterface $modules,
        private readonly RolePermissionRepositoryInterface $permissions,
    ) {
    }

    /**
     * @return int nombre de cases de la matrice créées ou remises à zéro
     */
    public function initialiser(bool $reinitialiserMatrice = false): int
    {
        foreach (RoleCode::cases() as $code) {
            if ($this->roles->findOneByCode($code) === null) {
                $this->roles->save(new Role($code));
            }
        }
        foreach (ModuleCode::cases() as $ordre => $code) {
            if ($this->modules->findOneByCode($code) === null) {
                $this->modules->save(new Module($code, $ordre + 1));
            }
        }

        return $this->chargerMatrice($reinitialiserMatrice);
    }

    private function chargerMatrice(bool $ecraser): int
    {
        $touchees = 0;
        foreach ($this->roles->findAllActive() as $role) {
            foreach ($this->modules->findAllOrdered() as $module) {
                $defaut = DefaultPermissionMatrix::pour($role->getCode(), $module->getCode());
                $case = $this->permissions->findOne($role, $module);

                if ($case === null) {
                    $case = new RolePermission($role, $module, $defaut['actions'], $defaut['interim']);
                } elseif ($ecraser) {
                    $case->definir($defaut['actions'], $defaut['interim']);
                } else {
                    continue;
                }

                $this->permissions->save($case);
                ++$touchees;
            }
        }

        return $touchees;
    }
}
