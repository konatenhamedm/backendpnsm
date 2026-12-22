<?php

namespace App\Pilotage\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class SignatureGroupeRequest
{
    /**
     * @param list<array{type: string, id: int}> $documents
     */
    public function __construct(
        #[Assert\Count(min: 1, max: 50)]
        public array $documents = [],
    ) {
    }
}
