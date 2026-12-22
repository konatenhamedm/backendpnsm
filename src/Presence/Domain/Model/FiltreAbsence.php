<?php

namespace App\Presence\Domain\Model;

use App\Presence\Domain\Enum\StatutAbsence;

/**
 * Onglets : mes_demandes, a_traiter, tous.
 */
final readonly class FiltreAbsence
{
    public function __construct(public string $onglet = 'tous', public ?StatutAbsence $statut = null)
    {
    }
}
