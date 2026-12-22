<?php

namespace App\Archive\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Lot de dossiers papier numérisés : chaque dossier est déjà déposé (POST /fichiers).
 */
final readonly class LotRequest
{
    /**
     * @param list<array{titre?: string, fichierId?: string}> $dossiers
     */
    public function __construct(
        #[Assert\NotBlank, Assert\Length(max: 120)]
        public string $lot = '',
        #[Assert\Count(min: 1, max: 200, minMessage: 'Ajoutez au moins un dossier au lot.')]
        #[Assert\All([new Assert\Collection(fields: ['titre' => [new Assert\NotBlank(), new Assert\Length(max: 255)], 'fichierId' => new Assert\Optional([new Assert\Type('string')])])])]
        public array $dossiers = [],
    ) {
    }
}
