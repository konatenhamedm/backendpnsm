<?php

namespace App\Personnel\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class RefusRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Indiquez le motif du refus.')]
        public string $motif = '',
    ) {
    }
}
