<?php

namespace App\Accueil\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ReporterRendezVousRequest
{
    public function __construct(
        #[Assert\NotNull]
        public ?\DateTimeImmutable $debut = null,
        #[Assert\NotNull]
        public ?\DateTimeImmutable $fin = null,
    ) {
    }
}
