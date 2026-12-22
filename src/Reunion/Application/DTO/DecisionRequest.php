<?php

namespace App\Reunion\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Décision prise en réunion : chacune a un responsable et une échéance.
 */
final readonly class DecisionRequest
{
    public function __construct(
        #[Assert\NotBlank]
        public string $libelle = '',
        #[Assert\NotNull, Assert\Positive]
        public ?int $responsableId = null,
        #[Assert\NotNull]
        public ?\DateTimeImmutable $echeance = null,
    ) {
    }
}
