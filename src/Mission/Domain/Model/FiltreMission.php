<?php

namespace App\Mission\Domain\Model;

use App\Mission\Domain\Enum\StatutMission;
use App\Mission\Domain\Enum\TypeMission;

/**
 * Critères de la liste (et du calendrier : du / au). Onglets : tous, mes_missions, a_valider.
 */
final readonly class FiltreMission
{
    public function __construct(
        public string $onglet = 'tous',
        public ?StatutMission $statut = null,
        public ?TypeMission $type = null,
        public ?int $uniteId = null,
        public ?string $terme = null,
        public ?\DateTimeImmutable $du = null,
        public ?\DateTimeImmutable $au = null,
    ) {
    }
}
