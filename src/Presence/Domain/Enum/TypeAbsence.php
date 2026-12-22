<?php

namespace App\Presence\Domain\Enum;

enum TypeAbsence: string
{
    case CONGE = 'CONGE';
    case PERMISSION = 'PERMISSION';
    case ARRET_TRAVAIL = 'ARRET_TRAVAIL';
    case AUTRE = 'AUTRE';
}
