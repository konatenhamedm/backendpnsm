<?php

namespace App\Accueil\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class AnnoncerVisiteurRequest
{
    public function __construct(
        #[Assert\NotBlank, Assert\Length(max: 160)]
        public string $nom = '',
        #[Assert\Length(max: 180)]
        public ?string $organisation = null,
        #[Assert\Length(max: 40)]
        public ?string $telephone = null,
        #[Assert\Length(max: 80)]
        public ?string $pieceIdentite = null,
        #[Assert\NotBlank, Assert\Length(max: 1000)]
        public string $motif = '',
        #[Assert\Positive]
        public int $personneViseeId = 0,
    ) {
    }
}
