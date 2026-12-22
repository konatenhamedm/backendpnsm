<?php

namespace App\Security\Application\DTO\Utilisateur;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class CreateUtilisateurRequest
{
    /**
     * @param list<RoleAttributionRequest> $roles rôle Agent par défaut si la liste est vide
     */
    public function __construct(
        #[Assert\NotBlank, Assert\Email]
        public string $email = '',
        #[Assert\NotBlank, Assert\Length(max: 120)]
        public string $nom = '',
        #[Assert\NotBlank, Assert\Length(max: 160)]
        public string $prenoms = '',
        #[Assert\NotBlank, Assert\Length(min: 8, minMessage: 'Le mot de passe doit contenir au moins 8 caractères.')]
        public string $password = '',
        #[Assert\Valid]
        public array $roles = [],
    ) {
    }
}
