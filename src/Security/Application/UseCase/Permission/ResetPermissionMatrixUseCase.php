<?php

namespace App\Security\Application\UseCase\Permission;

use App\Security\Application\Service\AuditLogger;
use App\Security\Application\Service\SecuritySeeder;

class ResetPermissionMatrixUseCase
{
    public function __construct(private readonly SecuritySeeder $seeder, private readonly AuditLogger $audit)
    {
    }

    public function execute(): void
    {
        $this->seeder->initialiser(reinitialiserMatrice: true);
        $this->audit->log('permission.matrice_reinitialisee');
    }
}
