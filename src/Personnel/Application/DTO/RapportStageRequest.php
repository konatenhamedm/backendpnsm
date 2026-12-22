<?php

namespace App\Personnel\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class RapportStageRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Le rapport de stage est obligatoire.')]
        public string $fichierId = '',
    ) {
    }
}
