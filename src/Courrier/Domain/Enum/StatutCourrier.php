<?php

namespace App\Courrier\Domain\Enum;

/**
 * Étapes des circuits courrier. Arrivée : enregistré → transmis → imputé → en traitement → en visa
 * → répondu → clôturé → archivé. Départ : brouillon → en visa → à signer → signé → envoyé → clôturé.
 */
enum StatutCourrier: string
{
    case BROUILLON = 'BROUILLON';
    case ENREGISTRE = 'ENREGISTRE';
    case TRANSMIS = 'TRANSMIS';
    case IMPUTE = 'IMPUTE';
    case EN_TRAITEMENT = 'EN_TRAITEMENT';
    case EN_VISA = 'EN_VISA';
    case A_SIGNER = 'A_SIGNER';
    case SIGNE = 'SIGNE';
    case ENVOYE = 'ENVOYE';
    case REPONDU = 'REPONDU';
    case CLOTURE = 'CLOTURE';
    case ARCHIVE = 'ARCHIVE';
    case ANNULE = 'ANNULE';
    case CLASSE_SANS_SUITE = 'CLASSE_SANS_SUITE';

    /** Dossier terminé : plus d'échéance à surveiller. */
    public function estTermine(): bool
    {
        return \in_array($this, [self::REPONDU, self::CLOTURE, self::ARCHIVE, self::ANNULE, self::CLASSE_SANS_SUITE, self::ENVOYE], true);
    }
}
