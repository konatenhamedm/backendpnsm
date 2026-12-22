<?php

namespace App\Security\Application\UseCase\Utilisateur;

use App\Security\Application\DTO\Utilisateur\UtilisateurResponse;
use App\Security\Domain\Repository\UtilisateurRepositoryInterface;

class GetUtilisateurUseCase
{
    public function __construct(private readonly UtilisateurRepositoryInterface $utilisateurs)
    {
    }

    public function execute(int $id): UtilisateurResponse
    {
        return UtilisateurResponse::from($this->utilisateurs->getById($id));
    }
}
