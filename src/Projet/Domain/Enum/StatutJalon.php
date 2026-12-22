<?php

namespace App\Projet\Domain\Enum;

enum StatutJalon: string
{
    case A_VENIR = 'A_VENIR';
    case EN_COURS = 'EN_COURS';
    case TERMINE = 'TERMINE';

    /** Part du poids du jalon comptée dans l'avancement : terminé en entier, en cours pour moitié. */
    public function fraction(): float
    {
        return match ($this) {
            self::A_VENIR => 0.0,
            self::EN_COURS => 0.5,
            self::TERMINE => 1.0,
        };
    }
}
