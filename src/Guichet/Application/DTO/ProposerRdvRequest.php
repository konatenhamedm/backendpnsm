<?php

namespace App\Guichet\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ProposerRdvRequest
{
    public function __construct(
        #[Assert\NotNull]
        public ?\DateTimeImmutable $debut = null,
        #[Assert\NotNull]
        public ?\DateTimeImmutable $fin = null,
        #[Assert\Length(max: 160)]
        public ?string $lieu = null,
    ) {
    }
}
