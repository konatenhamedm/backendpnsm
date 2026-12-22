<?php

namespace App\Security\Domain\Enum;

/**
 * Étendue des dossiers visibles par un rôle.
 */
enum Perimetre: string
{
    case PROGRAMME = 'PROGRAMME';
    case POLE = 'POLE';
    case DOSSIERS_PROPRES = 'DOSSIERS_PROPRES';
}
