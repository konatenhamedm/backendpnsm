<?php

namespace App\Mission\Domain\Enum;

/**
 * Circuit : brouillon → à valider (pôle) → à signer (Directeur) → ordre de mission signé → en cours
 * → terminée (rapport attendu) → clôturée (rapport validé par le pôle).
 */
enum StatutMission: string
{
    case BROUILLON = 'BROUILLON';
    case A_VALIDER = 'A_VALIDER';
    case A_SIGNER = 'A_SIGNER';
    case ORDRE_SIGNE = 'ORDRE_SIGNE';
    case EN_COURS = 'EN_COURS';
    case TERMINEE = 'TERMINEE';
    case CLOTUREE = 'CLOTUREE';
    case ANNULEE = 'ANNULEE';

    /** L'ordre est signé : l'équipe est en mission (ou l'a été) et le rapport est attendu. */
    public function ordreSigne(): bool
    {
        return \in_array($this, [self::ORDRE_SIGNE, self::EN_COURS, self::TERMINEE, self::CLOTUREE], true);
    }
}
