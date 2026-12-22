<?php

namespace App\Courrier\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ReponseRequest
{
    public function __construct(
        #[Assert\NotBlank]
        public string $corps = '',
        #[Assert\Length(max: 255)]
        public ?string $objet = null,
    ) {
    }
}
