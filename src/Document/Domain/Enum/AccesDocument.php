<?php

namespace App\Document\Domain\Enum;

/**
 * Qui peut consulter un document de la bibliothèque.
 */
enum AccesDocument: string
{
    case TOUS = 'TOUS';
    case POLE = 'POLE';
    case DIRECTION = 'DIRECTION';
}
