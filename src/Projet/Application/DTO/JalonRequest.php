<?php

namespace App\Projet\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class JalonRequest
{
    public function __construct(
        #[Assert\NotBlank, Assert\Length(max: 255)]
        public string $libelle = '',
        #[Assert\Range(min: 1, max: 100)]
        public int $poids = 0,
        #[Assert\NotNull]
        public ?\DateTimeImmutable $echeance = null,
        #[Assert\Positive]
        public ?int $responsableId = null,
    ) {
    }
}
