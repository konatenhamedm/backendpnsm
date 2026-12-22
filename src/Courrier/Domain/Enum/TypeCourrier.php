<?php

namespace App\Courrier\Domain\Enum;

use App\Parametrage\Application\Service\ParametreCle;

enum TypeCourrier: string
{
    case LETTRE = 'LETTRE';
    case INVITATION = 'INVITATION';
    case NOTE_SERVICE = 'NOTE_SERVICE';
    case FACTURE = 'FACTURE';
    case RAPPORT_DISTRICT = 'RAPPORT_DISTRICT';
    case DEMANDE_STAGE = 'DEMANDE_STAGE';
    case PARTENARIAT = 'PARTENARIAT';
    case GUICHET = 'GUICHET';
    case AUTRE = 'AUTRE';

    /**
     * Paramètre qui porte le délai de traitement de ce type (modifiable par l'administrateur).
     */
    public function cleDelai(): ParametreCle
    {
        return ParametreCle::from('delai_courrier_' . strtolower($this->value));
    }
}
