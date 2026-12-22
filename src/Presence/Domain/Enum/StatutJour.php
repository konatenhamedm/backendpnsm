<?php

namespace App\Presence\Domain\Enum;

/**
 * Statut d'un agent un jour donné, dans l'ordre de priorité : absence accordée, mission ou atelier
 * dont l'ordre est signé, pointage ; sans rien un jour ouvré passé : absent non justifié.
 */
enum StatutJour: string
{
    case ABSENCE_ACCORDEE = 'ABSENCE_ACCORDEE';
    case EN_MISSION = 'EN_MISSION';
    case EN_ATELIER = 'EN_ATELIER';
    case PRESENT = 'PRESENT';
    case TELETRAVAIL = 'TELETRAVAIL';
    case NON_POINTE = 'NON_POINTE';
    case ABSENT_NON_JUSTIFIE = 'ABSENT_NON_JUSTIFIE';
    case NON_OUVRE = 'NON_OUVRE';

    /** Présence : au bureau ou en télétravail. */
    public function estPresence(): bool
    {
        return \in_array($this, [self::PRESENT, self::TELETRAVAIL], true);
    }

    /** Activité : présence, mission ou atelier. */
    public function estActivite(): bool
    {
        return $this->estPresence() || \in_array($this, [self::EN_MISSION, self::EN_ATELIER], true);
    }
}
