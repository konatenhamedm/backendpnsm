<?php

namespace App\Archive\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class SaveRubriqueRequest
{
    public function __construct(
        #[Assert\NotBlank, Assert\Length(max: 30), Assert\Regex('/^\d+(\.\d+)*$/', message: 'Le code est numérique : 2, 2.1, 2.1.3…')]
        public string $code = '',
        #[Assert\NotBlank, Assert\Length(max: 200)]
        public string $intitule = '',
        #[Assert\PositiveOrZero]
        public ?int $dureeAns = null,
        public bool $actif = true,
    ) {
    }
}
