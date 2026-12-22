<?php

namespace App\Parametrage\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class UpdateParametreRequest
{
    public function __construct(
        #[Assert\NotBlank, Assert\Length(max: 1000)]
        public string $valeur = '',
    ) {
    }
}
