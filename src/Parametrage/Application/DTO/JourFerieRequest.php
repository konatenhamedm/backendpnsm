<?php

namespace App\Parametrage\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class JourFerieRequest
{
    public function __construct(
        #[Assert\NotNull]
        public ?\DateTimeImmutable $date = null,
        #[Assert\NotBlank, Assert\Length(max: 120)]
        public string $libelle = '',
    ) {
    }
}
