<?php

namespace App\Document\Domain\Enum;

enum StatutNote: string
{
    case BROUILLON = 'BROUILLON';
    case EN_VISA = 'EN_VISA';
    case SIGNEE = 'SIGNEE';
    case PUBLIEE = 'PUBLIEE';
    case ABROGEE = 'ABROGEE';

    /** Une note publiée ou abrogée est lisible par ses destinataires. */
    public function estDiffusee(): bool
    {
        return $this === self::PUBLIEE || $this === self::ABROGEE;
    }
}
