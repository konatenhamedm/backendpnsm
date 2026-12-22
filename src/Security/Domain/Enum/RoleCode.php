<?php

namespace App\Security\Domain\Enum;

/**
 * Les quatorze rôles de la plateforme. Un agent peut en cumuler plusieurs.
 */
enum RoleCode: string
{
    case DIRECTEUR = 'DIRECTEUR';
    case ADJOINT = 'ADJOINT';
    case ADMIN = 'ADMIN';
    case CONTROLEUR = 'CONTROLEUR';
    case SECR_CENTRAL = 'SECR_CENTRAL';
    case SECR_ACCUEIL = 'SECR_ACCUEIL';
    case SUIVI_EVAL = 'SUIVI_EVAL';
    case RH = 'RH';
    case DAF = 'DAF';
    case ARCHIVISTE = 'ARCHIVISTE';
    case RESP_POLE = 'RESP_POLE';
    case RESP_PROJET = 'RESP_PROJET';
    case AGENT = 'AGENT';
    case STAGIAIRE = 'STAGIAIRE';

    public function label(): string
    {
        return match ($this) {
            self::DIRECTEUR => 'Directeur Coordonnateur',
            self::ADJOINT => 'Adjoint(e) du Directeur',
            self::ADMIN => 'Administrateur',
            self::CONTROLEUR => 'Contrôle et veille',
            self::SECR_CENTRAL => 'Secrétariat central',
            self::SECR_ACCUEIL => 'Secrétariat d\'en bas',
            self::SUIVI_EVAL => 'Suivi-évaluation',
            self::RH => 'Ressources humaines',
            self::DAF => 'DAF',
            self::ARCHIVISTE => 'Archiviste',
            self::RESP_POLE => 'Responsable de pôle',
            self::RESP_PROJET => 'Responsable de projet',
            self::AGENT => 'Agent',
            self::STAGIAIRE => 'Stagiaire',
        };
    }

    public function perimetre(): Perimetre
    {
        return match ($this) {
            self::RESP_POLE => Perimetre::POLE,
            self::RESP_PROJET, self::AGENT, self::STAGIAIRE => Perimetre::DOSSIERS_PROPRES,
            default => Perimetre::PROGRAMME,
        };
    }

    /**
     * Rôles que le secrétariat central et les RH peuvent attribuer : les autres reviennent à l'administrateur.
     *
     * @return list<self>
     */
    public static function attribuablesParDelegation(): array
    {
        return [self::AGENT, self::STAGIAIRE];
    }
}
