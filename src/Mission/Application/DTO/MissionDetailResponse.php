<?php

namespace App\Mission\Application\DTO;

use App\Parametrage\Application\Service\EtatEcheance;

/**
 * Fiche d'une mission : informations, équipe, ordre signé, rapport, pièces, historique et boutons disponibles.
 */
final readonly class MissionDetailResponse
{
    /**
     * @param array<string, mixed> $informations
     * @param list<array<string, mixed>> $equipe
     * @param array<string, mixed>|null $ordre
     * @param array<string, mixed> $rapport
     * @param list<array<string, mixed>> $pieces
     * @param list<array<string, mixed>> $historique
     * @param list<string> $actions
     */
    public function __construct(
        public MissionResponse $mission,
        public array $informations,
        public array $equipe,
        public ?array $ordre,
        public array $rapport,
        public ?EtatEcheance $echeanceRapport,
        public array $pieces,
        public array $historique,
        public array $actions,
    ) {
    }
}
