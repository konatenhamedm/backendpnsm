<?php

namespace App\Security\Application\DTO\Utilisateur;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class UpdateUtilisateurRequest
{
    public function __construct(
        #[Assert\NotBlank, Assert\Length(max: 120)]
        public string $nom = '',
        #[Assert\NotBlank, Assert\Length(max: 160)]
        public string $prenoms = '',
    ) {
    }
}
