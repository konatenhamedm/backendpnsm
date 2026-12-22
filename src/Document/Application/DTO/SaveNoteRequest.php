<?php

namespace App\Document\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class SaveNoteRequest
{
    /**
     * @param list<int> $uniteIds pôles destinataires ; vide = tout le personnel
     */
    public function __construct(
        #[Assert\NotBlank, Assert\Length(max: 200)]
        public string $titre = '',
        #[Assert\NotBlank]
        public string $corps = '',
        public array $uniteIds = [],
    ) {
    }
}
