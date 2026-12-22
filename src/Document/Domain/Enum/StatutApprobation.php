<?php

namespace App\Document\Domain\Enum;

/**
 * Étapes communes aux pièces qui passent au parapheur sans diffusion : attestations et bons de commande.
 */
enum StatutApprobation: string
{
    case BROUILLON = 'BROUILLON';
    case EN_VISA = 'EN_VISA';
    case A_SIGNER = 'A_SIGNER';
    case SIGNEE = 'SIGNEE';
}
