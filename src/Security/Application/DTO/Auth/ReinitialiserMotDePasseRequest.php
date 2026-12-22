<?php

namespace App\Security\Application\DTO\Auth;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ReinitialiserMotDePasseRequest
{
    public function __construct(
        #[Assert\NotBlank]
        public string $jeton = '',
        #[Assert\NotBlank, Assert\Length(min: 8, minMessage: 'Le mot de passe doit contenir au moins 8 caractères.'), Assert\Regex(pattern: '/(?=.*[A-Za-z])(?=.*\d)/', message: 'Le mot de passe doit mêler lettres et chiffres.')]
        public string $password = '',
    ) {
    }
}
