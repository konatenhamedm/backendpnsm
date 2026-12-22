<?php

namespace App\Mission\Domain\Enum;

enum TypeMission: string
{
    case MISSION_TERRAIN = 'MISSION_TERRAIN';
    case ATELIER = 'ATELIER';
    case FORMATION = 'FORMATION';
    case SUPERVISION = 'SUPERVISION';
    case REUNION_EXTERIEURE = 'REUNION_EXTERIEURE';
}
