<?php

namespace App\Archive\Application\DTO;

use App\Archive\Domain\Enum\AccesArchive;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class ClasserRequest
{
    public function __construct(
        #[Assert\Positive(message: 'Choisissez une rubrique du plan de classement.')]
        public int $rubriqueId = 0,
        /** Durée de conservation en années ; par défaut celle de la rubrique. */
        #[Assert\PositiveOrZero]
        public ?int $dureeAns = null,
        public AccesArchive $acces = AccesArchive::LIBRE,
    ) {
    }
}
