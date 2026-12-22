<?php

namespace App\Mission\Application\DTO;

use App\Mission\Domain\Enum\CategoriePiece;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class PieceRequest
{
    public function __construct(
        #[Assert\NotBlank]
        public string $fichierId = '',
        public CategoriePiece $categorie = CategoriePiece::PHOTO,
        #[Assert\Length(max: 255)]
        public ?string $legende = null,
    ) {
    }
}
