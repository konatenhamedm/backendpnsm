<?php

namespace App\Courrier\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Dépôt d'une pièce : si le libellé existe déjà, c'est une nouvelle version de cette pièce (le motif est alors demandé).
 */
final readonly class PieceCourrierRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Le fichier est obligatoire.')]
        public string $fichierId = '',
        #[Assert\NotBlank(message: 'Le libellé de la pièce est obligatoire.'), Assert\Length(max: 150)]
        public string $libelle = '',
        public ?string $motif = null,
    ) {
    }
}
