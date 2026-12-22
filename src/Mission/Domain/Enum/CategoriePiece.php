<?php

namespace App\Mission\Domain\Enum;

/**
 * Photos de la mission (équipe) et justificatifs de dépenses (réservés à la DAF).
 */
enum CategoriePiece: string
{
    case PHOTO = 'PHOTO';
    case JUSTIFICATIF = 'JUSTIFICATIF';
}
