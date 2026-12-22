<?php

namespace App\Accueil\Domain\Enum;

enum StatutRendezVous: string
{
    case DEMANDE = 'DEMANDE';
    case CONFIRME = 'CONFIRME';
    case REPORTE = 'REPORTE';
    case ANNULE = 'ANNULE';
    case HONORE = 'HONORE';
    case NON_HONORE = 'NON_HONORE';

    /** Seul un rendez-vous demandé, confirmé ou reporté est encore à tenir ; les autres sont clos. */
    public function occupe(): bool
    {
        return !\in_array($this, [self::ANNULE, self::HONORE, self::NON_HONORE], true);
    }
}
