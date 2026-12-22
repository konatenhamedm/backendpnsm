<?php

namespace App\Reunion\Domain\Enum;

/**
 * Planifiée → convoquée → en cours → compte rendu rédigé → compte rendu validé → clôturée.
 */
enum StatutReunion: string
{
    case PLANIFIEE = 'PLANIFIEE';
    case CONVOQUEE = 'CONVOQUEE';
    case EN_COURS = 'EN_COURS';
    case CR_REDIGE = 'CR_REDIGE';
    case CR_VALIDE = 'CR_VALIDE';
    case CLOTUREE = 'CLOTUREE';
    case ANNULEE = 'ANNULEE';

    /** Les décisions se prennent pendant la séance et jusqu'à la clôture. */
    public function accepteDecisions(): bool
    {
        return \in_array($this, [self::EN_COURS, self::CR_REDIGE, self::CR_VALIDE], true);
    }
}
