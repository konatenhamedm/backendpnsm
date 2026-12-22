<?php

namespace App\Security\Application\UseCase\Utilisateur;

use App\Security\Application\DTO\Utilisateur\CreateUtilisateurRequest;
use App\Security\Application\DTO\Utilisateur\UtilisateurResponse;
use App\Security\Application\Service\AuditLogger;
use App\Security\Application\Service\RoleAttributionService;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Repository\UtilisateurRepositoryInterface;
use App\Shared\Domain\Exception\DomainException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class CreateUtilisateurUseCase
{
    public function __construct(
        private readonly UtilisateurRepositoryInterface $utilisateurs,
        private readonly RoleAttributionService $attributions,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(CreateUtilisateurRequest $demande, Utilisateur $acteur): UtilisateurResponse
    {
        if ($this->utilisateurs->findOneByEmail($demande->email) !== null) {
            throw new DomainException('Un compte existe déjà avec cet e-mail.', 409);
        }

        $utilisateur = new Utilisateur($demande->email, $demande->nom, $demande->prenoms);
        $utilisateur->setPassword($this->hasher->hashPassword($utilisateur, $demande->password));
        $utilisateur->remplacerAttributions($this->attributions->construire($utilisateur, $demande->roles, $acteur));

        $this->utilisateurs->save($utilisateur);
        $this->audit->log('utilisateur.cree', 'Utilisateur', $utilisateur->getId(), ['email' => $utilisateur->getEmail()]);

        return UtilisateurResponse::from($utilisateur);
    }
}
