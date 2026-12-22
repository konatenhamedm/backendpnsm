<?php

namespace App\Rapport\Domain\Model;

use App\Rapport\Domain\Enum\StatutRapport;

/**
 * Onglets : tous, mes_rapports (que j'ai rédigés), a_traiter (à une étape où mon rôle agit).
 */
final readonly class FiltreRapport
{
    public function __construct(
        public string $onglet = 'tous',
        public ?StatutRapport $statut = null,
        public ?string $type = null,
        public ?int $uniteId = null,
        public ?string $terme = null,
    ) {
    }
}
