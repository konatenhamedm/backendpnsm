<?php

namespace App\Courrier\Domain\Enum;

enum PrioriteCourrier: string
{
    case NORMALE = 'NORMALE';
    case URGENTE = 'URGENTE';
    case TRES_URGENTE = 'TRES_URGENTE';
}
