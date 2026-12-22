<?php

namespace App\Courrier\Domain\Enum;

/**
 * Canal par lequel un courrier arrive.
 */
enum SourceCourrier: string
{
    case DEPOT_PHYSIQUE = 'DEPOT_PHYSIQUE';
    case POSTE = 'POSTE';
    case EMAIL = 'EMAIL';
    case WHATSAPP = 'WHATSAPP';
    case INTERNE = 'INTERNE';
    case GUICHET = 'GUICHET';
}
