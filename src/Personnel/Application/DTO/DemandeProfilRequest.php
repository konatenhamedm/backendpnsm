<?php

namespace App\Personnel\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Informations qu'un agent demande à modifier dans son profil (voir DemandeProfil::CHAMPS).
 */
final readonly class DemandeProfilRequest
{
    public function __construct(
        #[Assert\Email, Assert\Length(max: 180)]
        public ?string $email = null,
        #[Assert\Length(max: 30)]
        public ?string $telephone = null,
    ) {
    }
}
