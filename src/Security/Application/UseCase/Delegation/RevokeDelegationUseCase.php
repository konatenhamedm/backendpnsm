<?php

namespace App\Security\Application\UseCase\Delegation;

use App\Security\Application\Service\AuditLogger;
use App\Security\Application\Service\PermissionChecker;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction;
use App\Security\Domain\Repository\DelegationRepositoryInterface;
use App\Shared\Domain\Exception\ForbiddenException;

class RevokeDelegationUseCase
{
    public function __construct(
        private readonly DelegationRepositoryInterface $delegations,
        private readonly PermissionChecker $permissions,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(int $id, Utilisateur $acteur): void
    {
        $delegation = $this->delegations->getById($id);
        $estAdmin = $this->permissions->peut($acteur, ModuleCode::ADMINISTRATION, PermissionAction::PARAMETRER);
        if ($delegation->getDelegant() !== $acteur && !$estAdmin) {
            throw new ForbiddenException('Seul le délégant ou l\'administrateur révoque une délégation.');
        }

        $delegation->revoquer();
        $this->delegations->save($delegation);
        $this->audit->log('delegation.revoquee', 'Delegation', $id);
    }
}
