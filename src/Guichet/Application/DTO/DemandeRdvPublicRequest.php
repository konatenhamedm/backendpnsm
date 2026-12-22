<?php

namespace App\Guichet\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class DemandeRdvPublicRequest
{
    public function __construct(
        #[Assert\NotBlank, Assert\Length(max: 160)]
        public string $nom = '',
        #[Assert\Length(max: 180)]
        public ?string $organisation = null,
        #[Assert\NotBlank, Assert\Email]
        public string $email = '',
        #[Assert\Length(max: 40)]
        public ?string $telephone = null,
        #[Assert\NotBlank, Assert\Length(max: 1000)]
        public string $motif = '',
        #[Assert\NotNull]
        public ?\DateTimeImmutable $debut = null,
        /** Champ piège : un humain ne le remplit pas. */
        public ?string $siteWeb = null,
        public ?string $captchaJeton = null,
        public ?string $captchaReponse = null,
    ) {
    }
}
