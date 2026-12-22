<?php

namespace App\Notification\Domain\Enum;

enum RubriqueNotification: string
{
    case COURRIER = 'COURRIER';
    case MISSION = 'MISSION';
    case ABSENCE = 'ABSENCE';
    case REUNION = 'REUNION';
    case RAPPORT = 'RAPPORT';
    case PROJET = 'PROJET';
    case DELAI = 'DELAI';
    case ESCALADE = 'ESCALADE';
    case RH = 'RH';
    case DOCUMENT = 'DOCUMENT';
    case PILOTAGE = 'PILOTAGE';
}
