<?php

namespace App\Archive\Domain\Enum;

enum StatutArchive: string
{
    case A_CLASSER = 'A_CLASSER';
    case CLASSEE = 'CLASSEE';
    case CONSERVEE = 'CONSERVEE';
    case DETRUITE = 'DETRUITE';
}
