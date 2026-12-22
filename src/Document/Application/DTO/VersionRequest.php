<?php

namespace App\Document\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class VersionRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Le fichier de la version est obligatoire.')]
        public string $fichierId = '',
        public ?string $commentaire = null,
    ) {
    }
}
