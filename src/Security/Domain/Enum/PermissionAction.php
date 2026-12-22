<?php

namespace App\Security\Domain\Enum;

/**
 * Les huit actions de la matrice des permissions.
 */
enum PermissionAction: string
{
    case LIRE = 'L';
    case CREER = 'C';
    case TRAITER = 'T';
    case IMPUTER = 'I';
    case VALIDER = 'V';
    case SIGNER = 'S';
    case ARCHIVER = 'A';
    case PARAMETRER = 'P';

    public function label(): string
    {
        return match ($this) {
            self::LIRE => 'Lire',
            self::CREER => 'Créer',
            self::TRAITER => 'Traiter',
            self::IMPUTER => 'Imputer',
            self::VALIDER => 'Valider',
            self::SIGNER => 'Signer',
            self::ARCHIVER => 'Archiver',
            self::PARAMETRER => 'Paramétrer',
        };
    }

    /**
     * Actions qu'une délégation peut transmettre : jamais l'archivage ni le paramétrage.
     *
     * @return list<self>
     */
    public static function delegables(): array
    {
        return [self::TRAITER, self::IMPUTER, self::VALIDER, self::SIGNER];
    }
}
