<?php

namespace App\Projet\Domain\Enum;

/**
 * Ce qui se rattache à un projet. Les documents s'ajouteront avec leur module.
 */
enum TypeLien: string
{
    case MISSION = 'MISSION';
    case REUNION = 'REUNION';
    case RAPPORT = 'RAPPORT';
}
