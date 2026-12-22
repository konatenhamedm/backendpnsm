<?php

namespace App\Notification\Domain\Enum;

/**
 * Immédiat : un e-mail à chaque notification. Récapitulatif : un seul à 17 h (les urgences partent tout de suite).
 */
enum ModeNotification: string
{
    case IMMEDIAT = 'IMMEDIAT';
    case RECAPITULATIF = 'RECAPITULATIF';
}
