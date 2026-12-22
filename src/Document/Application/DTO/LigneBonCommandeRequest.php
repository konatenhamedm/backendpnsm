<?php

namespace App\Document\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class LigneBonCommandeRequest
{
    public function __construct(
        #[Assert\NotBlank, Assert\Length(max: 255)]
        public string $designation = '',
        #[Assert\Positive]
        public int $quantite = 1,
        #[Assert\PositiveOrZero]
        public int $prixUnitaire = 0,
    ) {
    }
}
