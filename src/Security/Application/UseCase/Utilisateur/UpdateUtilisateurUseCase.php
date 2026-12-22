<?php

namespace App\Security\Application\UseCase\Utilisateur;

use App\Security\Application\DTO\Utilisateur\UpdateUtilisateurRequest;
use App\Security\Application\DTO\Utilisateur\UtilisateurResponse;
use App\Security\Application\Service\AuditLogger;
use App\Security\Domain\Repository\UtilisateurRepositoryInterface;

class UpdateUtilisateurUseCase
{
    public function __construct(private readonly UtilisateurRepositoryInterface $utilisateurs, private readonly AuditLogger $audit)
    {
    }

    public function execute(int $id, UpdateUtilisateurRequest $demande): UtilisateurResponse
    {
        $utilisateur = $this->utilisateurs->getById($id);
        $utilisateur->renommer($demande->nom, $demande->prenoms);

        $this->utilisateurs->save($utilisateur);
        $this->audit->log('utilisateur.modifie', 'Utilisateur', $id);

        return UtilisateurResponse::from($utilisateur);
    }
}
