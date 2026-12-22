<?php

namespace App\Security\Domain\Enum;

/**
 * Les treize modules : onze modules métier, le pilotage et l'administration.
 */
enum ModuleCode: string
{
    case GUICHET = 'M1';
    case ACCUEIL = 'M2';
    case COURRIER = 'M3';
    case MISSIONS = 'M4';
    case PRESENCES = 'M5';
    case REUNIONS = 'M6';
    case RAPPORTS = 'M7';
    case PROJETS = 'M8';
    case PERSONNEL = 'M9';
    case DOCUMENTS = 'M10';
    case ARCHIVES = 'M11';
    case PILOTAGE = 'PIL';
    case ADMINISTRATION = 'ADM';

    public function label(): string
    {
        return match ($this) {
            self::GUICHET => 'Guichet unique',
            self::ACCUEIL => 'Accueil et rendez-vous',
            self::COURRIER => 'Courrier',
            self::MISSIONS => 'Missions',
            self::PRESENCES => 'Présences et absences',
            self::REUNIONS => 'Réunions',
            self::RAPPORTS => 'Rapports d\'activité',
            self::PROJETS => 'Projets',
            self::PERSONNEL => 'Personnel et stagiaires',
            self::DOCUMENTS => 'Documents et notes de service',
            self::ARCHIVES => 'Archives',
            self::PILOTAGE => 'Pilotage',
            self::ADMINISTRATION => 'Administration',
        };
    }
}
