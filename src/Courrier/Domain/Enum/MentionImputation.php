<?php

namespace App\Courrier\Domain\Enum;

/**
 * Mentions de la fiche d'imputation papier.
 */
enum MentionImputation: string
{
    case ATTRIBUTION = 'ATTRIBUTION';
    case INFORMATION = 'INFORMATION';
    case AVIS = 'AVIS';
    case SUITE_A_DONNER = 'SUITE_A_DONNER';
    case URGENT = 'URGENT';
    case ME_VOIR = 'ME_VOIR';
    case CLASSER = 'CLASSER';
}
