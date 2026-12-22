<?php

namespace App\Reunion\Domain\Enum;

enum StatutDecision: string
{
    case A_FAIRE = 'A_FAIRE';
    case EN_COURS = 'EN_COURS';
    case REALISEE = 'REALISEE';
}
