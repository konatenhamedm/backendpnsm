<?php

namespace App\Accueil\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class SaveRendezVousRequest
{
    public function __construct(
        #[Assert\NotBlank, Assert\Length(max: 200)]
        public string $titre = '',
        #[Assert\Length(max: 1000)]
        public ?string $motif = null,
        #[Assert\Length(max: 160)]
        public ?string $lieu = null,
        /** Agent dont c'est l'agenda ; vide = le Directeur. */
        #[Assert\Positive]
        public ?int $agentId = null,
        #[Assert\NotNull]
        public ?\DateTimeImmutable $debut = null,
        #[Assert\NotNull]
        public ?\DateTimeImmutable $fin = null,
    ) {
    }
}
