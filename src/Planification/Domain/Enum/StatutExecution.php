<?php

namespace App\Planification\Domain\Enum;

enum StatutExecution: string
{
    case SUCCES = 'SUCCES';
    case ECHEC = 'ECHEC';
}
