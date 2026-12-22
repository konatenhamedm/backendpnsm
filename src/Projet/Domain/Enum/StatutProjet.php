<?php

namespace App\Projet\Domain\Enum;

enum StatutProjet: string
{
    case EN_PREPARATION = 'EN_PREPARATION';
    case EN_COURS = 'EN_COURS';
    case SUSPENDU = 'SUSPENDU';
    case TERMINE = 'TERMINE';
}
