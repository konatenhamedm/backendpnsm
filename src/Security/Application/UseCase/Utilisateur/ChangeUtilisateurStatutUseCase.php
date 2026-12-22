<?php

namespace App\Security\Application\UseCase\Utilisateur;

use App\Security\Application\DTO\Utilisateur\UtilisateurResponse;
use App\Security\Application\Service\AuditLogger;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Repository\UtilisateurRepositoryInterface;
use App\Shared\Domain\Exception\DomainException;

/**
 * Active ou désactive un compte. Un compte ne se supprime pas : on garde la trace de ses actions.
 */
class ChangeUtilisateurStatutUseCase
{
    public function __construct(private readonly UtilisateurRepositoryInterface $utilisateurs, private readonly AuditLogger $audit)
    {
    }

    public function execute(int $id, bool $actif, Utilisateur $acteur): UtilisateurResponse
    {
        $utilisateur = $this->utilisateurs->getById($id);
        if (!$actif && $utilisateur->getId() === $acteur->getId()) {
            throw new DomainException('Vous ne pouvez pas désactiver votre propre compte.');
        }

        $utilisateur->setIsActive($actif);
        $this->utilisateurs->save($utilisateur);
        $this->audit->log($actif ? 'utilisateur.active' : 'utilisateur.desactive', 'Utilisateur', $id);

        return UtilisateurResponse::from($utilisateur);
    }
}
