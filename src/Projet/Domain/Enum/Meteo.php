<?php

namespace App\Projet\Domain\Enum;

enum Meteo: string
{
    case VERT = 'VERT';
    case ORANGE = 'ORANGE';
    case ROUGE = 'ROUGE';

    public function libelle(): string
    {
        return match ($this) {
            self::VERT => 'Dans les temps',
            self::ORANGE => 'À surveiller',
            self::ROUGE => 'En difficulté',
        };
    }
}
