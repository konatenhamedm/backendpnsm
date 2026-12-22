<?php

namespace App\Personnel\Domain\Enum;

enum StatutDemandeProfil: string
{
    case EN_ATTENTE = 'EN_ATTENTE';
    case VALIDEE = 'VALIDEE';
    case REFUSEE = 'REFUSEE';
}
