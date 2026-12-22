<?php

namespace App\Personnel\Application\DTO;

use App\Personnel\Domain\Enum\TypeEvenement;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class EvenementRequest
{
    public function __construct(
        public TypeEvenement $type = TypeEvenement::CARRIERE,
        #[Assert\NotBlank, Assert\Length(max: 200)]
        public string $libelle = '',
        #[Assert\NotNull]
        public ?\DateTimeImmutable $dateEvenement = null,
        public ?string $detail = null,
        public ?string $fichierId = null,
    ) {
    }
}
