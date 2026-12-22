<?php

namespace App\Security\UI\Attribute;

use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction;

/**
 * Protège une route : le compte connecté doit avoir cette action sur ce module dans la matrice des permissions.
 */
#[\Attribute(\Attribute::TARGET_METHOD | \Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final readonly class RequiresPermission
{
    public function __construct(public ModuleCode $module, public PermissionAction $action)
    {
    }
}
