<?php

namespace App\Mission\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class MembreRequest
{
    public function __construct(
        #[Assert\NotNull]
        public ?int $agentId = null,
        #[Assert\NotBlank, Assert\Length(max: 80)]
        public string $qualite = 'Membre',
        public bool $chef = false,
    ) {
    }
}
