<?php

namespace App\Personnel\Domain\Enum;

/**
 * Rubriques du dossier d'un agent (à faire valider par le programme).
 */
enum TypeEvenement: string
{
    case CARRIERE = 'CARRIERE';
    case ACTE = 'ACTE';
    case FORMATION = 'FORMATION';
    case DEVELOPPEMENT = 'DEVELOPPEMENT';
}
