<?php

namespace App\Organisation\Domain\Enum;

enum StatutAgent: string
{
    case FONCTIONNAIRE = 'FONCTIONNAIRE';
    case CONTRACTUEL = 'CONTRACTUEL';
    case PERSONNEL_PARTENAIRE = 'PERSONNEL_PARTENAIRE';
}
