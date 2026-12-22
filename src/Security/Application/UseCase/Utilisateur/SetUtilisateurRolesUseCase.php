<?php

namespace App\Security\Application\UseCase\Utilisateur;

use App\Security\Application\DTO\Utilisateur\SetRolesRequest;
use App\Security\Application\DTO\Utilisateur\UtilisateurResponse;
use App\Security\Application\Service\AuditLogger;
use App\Security\Application\Service\RoleAttributionService;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Repository\UtilisateurRepositoryInterface;

class SetUtilisateurRolesUseCase
{
    public function __construct(
        private readonly UtilisateurRepositoryInterface $utilisateurs,
        private readonly RoleAttributionService $attributions,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(int $id, SetRolesRequest $demande, Utilisateur $acteur): UtilisateurResponse
    {
        $utilisateur = $this->utilisateurs->getById($id);
        $utilisateur->remplacerAttributions($this->attributions->construire($utilisateur, $demande->roles, $acteur));

        $this->utilisateurs->save($utilisateur);
        $this->audit->log('utilisateur.roles_modifies', 'Utilisateur', $id, [
            'roles' => array_map(static fn ($r) => $r->role->value, $demande->roles),
        ]);

        return UtilisateurResponse::from($utilisateur);
    }
}
