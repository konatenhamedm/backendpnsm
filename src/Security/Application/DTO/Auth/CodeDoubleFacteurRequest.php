<?php

namespace App\Security\Application\DTO\Auth;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class CodeDoubleFacteurRequest
{
    public function __construct(
        #[Assert\NotBlank]
        public string $defi = '',
        #[Assert\NotBlank]
        public string $code = '',
    ) {
    }
}
