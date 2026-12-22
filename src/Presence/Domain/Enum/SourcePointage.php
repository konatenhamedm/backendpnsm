<?php

namespace App\Presence\Domain\Enum;

/**
 * D'où vient le pointage : réseau du siège ou de l'annexe, QR code de l'entrée, ou déclaration de télétravail.
 */
enum SourcePointage: string
{
    case RESEAU = 'RESEAU';
    case QR = 'QR';
    case DECLARATION = 'DECLARATION';
}
