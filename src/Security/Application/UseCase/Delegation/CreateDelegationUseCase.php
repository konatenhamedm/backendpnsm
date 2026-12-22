<?php

namespace App\Security\Application\UseCase\Delegation;

use App\Security\Application\DTO\Delegation\CreateDelegationRequest;
use App\Security\Application\DTO\Delegation\DelegationResponse;
use App\Security\Application\Service\AuditLogger;
use App\Security\Application\Service\PermissionChecker;
use App\Security\Domain\Entity\Delegation;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction;
use App\Security\Domain\Repository\DelegationRepositoryInterface;
use App\Security\Domain\Repository\UtilisateurRepositoryInterface;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\ForbiddenException;

class CreateDelegationUseCase
{
    public function __construct(
        private readonly DelegationRepositoryInterface $delegations,
        private readonly UtilisateurRepositoryInterface $utilisateurs,
        private readonly PermissionChecker $permissions,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(CreateDelegationRequest $demande, Utilisateur $acteur): DelegationResponse
    {
        $delegant = $this->resoudreDelegant($demande, $acteur);
        $delegue = $this->utilisateurs->getById((int) $demande->delegueId);

        if ($delegue === $delegant) {
            throw new DomainException('On ne peut pas se déléguer à soi-même.');
        }
        if (!$delegue->isActive()) {
            throw new DomainException('Le délégué doit avoir un compte actif.');
        }
        if (!$this->permissions->peutDeleguer($delegant)) {
            throw new ForbiddenException('Ce compte n\'a aucun pouvoir à déléguer.');
        }

        $delegation = new Delegation($delegant, $delegue, $demande->dateDebut->setTime(0, 0), $demande->dateFin->setTime(0, 0), $demande->motif);
        $this->delegations->save($delegation);
        $this->audit->log('delegation.creee', 'Delegation', $delegation->getId(), [
            'delegant' => $delegant->getEmail(), 'delegue' => $delegue->getEmail(), 'fin' => $delegation->getDateFin()->format('Y-m-d'),
        ]);

        return DelegationResponse::from($delegation);
    }

    private function resoudreDelegant(CreateDelegationRequest $demande, Utilisateur $acteur): Utilisateur
    {
        if ($demande->delegantId === null || $demande->delegantId === $acteur->getId()) {
            return $acteur;
        }
        if (!$this->permissions->peut($acteur, ModuleCode::ADMINISTRATION, PermissionAction::PARAMETRER)) {
            throw new ForbiddenException('Seul l\'administrateur délègue au nom d\'un autre compte.');
        }

        return $this->utilisateurs->getById($demande->delegantId);
    }
}
