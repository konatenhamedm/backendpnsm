<?php

namespace App\Reunion\Domain\Model;

use App\Reunion\Domain\Enum\StatutReunion;

/**
 * Onglets : toutes, mes_reunions (organisateur ou convoqué), a_venir.
 */
final readonly class FiltreReunion
{
    public function __construct(
        public string $onglet = 'toutes',
        public ?StatutReunion $statut = null,
        public ?string $type = null,
        public ?\DateTimeImmutable $du = null,
        public ?\DateTimeImmutable $au = null,
        public ?string $terme = null,
    ) {
    }
}
