<?php

namespace App\Planification\Application\DTO;

use App\Planification\Domain\Entity\ExecutionTache;

final readonly class TacheResponse
{
    /**
     * @param array<string, mixed>|null $derniere
     */
    public function __construct(
        public string $code,
        public string $libelle,
        public string $frequence,
        public bool $actif,
        public ?array $derniere,
        public string $prochaine,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public static function execution(ExecutionTache $e): array
    {
        return [
            'debut' => $e->getDebutAt()->format(\DATE_ATOM),
            'fin' => $e->getFinAt()?->format(\DATE_ATOM),
            'statut' => $e->getStatut()->value,
            'traites' => $e->getTraites(),
            'message' => $e->getMessage(),
            'manuelle' => $e->isManuelle(),
        ];
    }
}
