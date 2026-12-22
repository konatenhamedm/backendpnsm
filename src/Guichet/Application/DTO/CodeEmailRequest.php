<?php

namespace App\Guichet\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class CodeEmailRequest
{
    public function __construct(
        #[Assert\NotBlank, Assert\Email] public string $email = '',
        public ?string $captchaJeton = null,
        public ?string $captchaReponse = null,
    ) {
    }
}
