<?php

namespace App\Courrier\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Réimputation par le pôle pilote à un agent de son pôle, qui devient le nouveau pilote.
 */
final readonly class ReimputerRequest
{
    public function __construct(
        #[Assert\NotNull]
        public ?int $agentId = null,
        public ?string $instructions = null,
        #[Assert\Positive]
        public ?int $delaiJours = null,
    ) {
    }
}
