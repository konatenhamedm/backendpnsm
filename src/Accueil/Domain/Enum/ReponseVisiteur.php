<?php

namespace App\Accueil\Domain\Enum;

/**
 * Réponse de la personne visée à l'annonce d'un visiteur (liste à faire valider par le programme).
 */
enum ReponseVisiteur: string
{
    case EN_ATTENTE = 'EN_ATTENTE';
    case A_FAIRE_MONTER = 'A_FAIRE_MONTER';
    case PATIENTER = 'PATIENTER';
    case REPORTER = 'REPORTER';
}
