<?php

namespace App\Archive\Domain\Enum;

/**
 * Nature du dossier versé : un dossier de la plateforme ou un lot papier numérisé.
 */
enum TypeDossier: string
{
    case COURRIER = 'COURRIER';
    case RAPPORT = 'RAPPORT';
    case PAPIER = 'PAPIER';
}
