<?php

namespace App\Security\Application\DTO\Permission;

final readonly class PermissionMatrixResponse
{
    /**
     * @param list<array{code: string, nom: string}>                                                $roles
     * @param list<array{code: string, nom: string}>                                                $modules
     * @param list<array{code: string, label: string}>                                              $actions
     * @param list<array{role: string, module: string, actions: list<string>, actionsInterim: list<string>}> $cases
     */
    public function __construct(
        public array $roles,
        public array $modules,
        public array $actions,
        public array $cases,
    ) {
    }
}
