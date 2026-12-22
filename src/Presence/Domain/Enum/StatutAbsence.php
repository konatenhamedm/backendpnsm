<?php

namespace App\Presence\Domain\Enum;

/**
 * Circuit : soumise → avis du pôle donné → vérifiée (solde, conformité) → accordée ou refusée.
 */
enum StatutAbsence: string
{
    case SOUMISE = 'SOUMISE';
    case AVIS_DONNE = 'AVIS_DONNE';
    case VERIFIEE = 'VERIFIEE';
    case ACCORDEE = 'ACCORDEE';
    case REFUSEE = 'REFUSEE';
    case ANNULEE = 'ANNULEE';

    /** La demande compte encore : elle bloque les chevauchements. */
    public function estActive(): bool
    {
        return !\in_array($this, [self::REFUSEE, self::ANNULEE], true);
    }
}
