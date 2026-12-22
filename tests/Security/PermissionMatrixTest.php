<?php

namespace App\Tests\Security;

use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction;
use App\Security\Domain\Enum\RoleCode;
use App\Security\Domain\Service\DefaultPermissionMatrix;
use PHPUnit\Framework\TestCase;

final class PermissionMatrixTest extends TestCase
{
    public function testChaqueCoupleRoleModuleEstLisible(): void
    {
        foreach (RoleCode::cases() as $role) {
            foreach (ModuleCode::cases() as $module) {
                $droits = DefaultPermissionMatrix::pour($role, $module);
                self::assertContainsOnlyInstancesOf(PermissionAction::class, [...$droits['actions'], ...$droits['interim']]);
            }
        }
    }

    public function testLeStagiaireNeModifieRien(): void
    {
        $droits = DefaultPermissionMatrix::pour(RoleCode::STAGIAIRE, ModuleCode::COURRIER);
        self::assertSame([PermissionAction::LIRE], $droits['actions']);
    }
}
