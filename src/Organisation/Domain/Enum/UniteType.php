<?php

namespace App\Organisation\Domain\Enum;

enum UniteType: string
{
    case DIRECTION = 'DIRECTION';
    case SERVICE_APPUI = 'SERVICE_APPUI';
    case POLE_TECHNIQUE = 'POLE_TECHNIQUE';
}
