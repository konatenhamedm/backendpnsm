<?php

namespace App\Shared\Domain\Enum;

/**
 * Types de dossier numérotés : PNSM/<sigle>/<année>/<numéro sur n chiffres>.
 */
enum TypeReference: string
{
    case COURRIER_ARRIVE = 'ARR';
    case COURRIER_DEPART = 'DEP';
    case GUICHET = 'GU';
    case ORDRE_MISSION = 'OM';
    case NOTE_SERVICE = 'NS';
    case REUNION = 'REU';
    case RAPPORT = 'RAP';
    case PROJET = 'PRJ';
    case ARCHIVE = 'ARC';
    case ATTESTATION = 'ATT';
    case BON_COMMANDE = 'BC';

    public function largeur(): int
    {
        return match ($this) {
            self::COURRIER_ARRIVE, self::COURRIER_DEPART, self::GUICHET, self::ARCHIVE => 5,
            self::ORDRE_MISSION, self::REUNION, self::RAPPORT, self::ATTESTATION, self::BON_COMMANDE => 4,
            self::NOTE_SERVICE, self::PROJET => 3,
        };
    }
}
