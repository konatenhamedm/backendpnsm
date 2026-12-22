<?php

namespace App\Guichet\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class EchangePublicRequest
{
    public function __construct(
        #[Assert\NotBlank] public string $reference = '',
        #[Assert\NotBlank, Assert\Email] public string $email = '',
        #[Assert\NotBlank, Assert\Length(max: 2000)] public string $message = '',
        public ?string $siteWeb = null,
        public ?string $captchaJeton = null,
        public ?string $captchaReponse = null,
    ) {
    }
}
