<?php

namespace App\Parametrage\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Création (code obligatoire) ou modification d'une valeur de référentiel.
 */
final readonly class ValeurReferentielRequest
{
    /**
     * @param array<string, mixed>|null $meta
     */
    public function __construct(
        #[Assert\Regex('/^[A-Z0-9_]{2,40}$/', message: 'Le code se compose de majuscules, chiffres et tirets bas.')]
        public ?string $code = null,
        #[Assert\NotBlank, Assert\Length(max: 160)]
        public string $libelle = '',
        public int $ordre = 100,
        public bool $actif = true,
        public ?array $meta = null,
    ) {
    }
}
