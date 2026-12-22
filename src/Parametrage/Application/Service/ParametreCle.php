<?php

namespace App\Parametrage\Application\Service;

/**
 * Catalogue des réglages connus : clé, valeur par défaut et description.
 */
enum ParametreCle: string
{
    case ASSISTANCE_IA = 'assistance_ia';
    case EMAIL_ENVOI = 'email_envoi';
    case ADRESSE_PROGRAMME = 'adresse_programme';
    case SITE_PROGRAMME = 'site_programme';
    case AGE_RETRAITE = 'age_retraite';
    case DELAI_RAPPORT_MISSION = 'delai_rapport_mission';
    case ECHEANCE_RAPPORT_MENSUEL = 'echeance_rapport_mensuel';
    case SEUIL_ORANGE_POURCENT = 'seuil_orange_pourcent';
    case SEUIL_ESCALADE_HEURES = 'seuil_escalade_heures';
    case HORAIRE_ARRIVEE = 'horaire_arrivee';
    case HORAIRE_DEPART = 'horaire_depart';
    case TELETRAVAIL_ADMIS = 'teletravail_admis';
    case RESEAUX_POINTAGE = 'reseaux_pointage';
    case CONGES_ANNUELS = 'conges_annuels';
    case POIDS_JALONS_PAR_DIRECTION = 'poids_jalons_par_direction';
    case METEO_ROUGE_JALONS_RETARD = 'meteo_rouge_jalons_retard';
    case METEO_ROUGE_JOURS_RETARD = 'meteo_rouge_jours_retard';
    case METEO_ROUGE_ECART_POINTS = 'meteo_rouge_ecart_points';
    case METEO_ORANGE_JALONS_RETARD = 'meteo_orange_jalons_retard';
    case METEO_ORANGE_ECART_POINTS = 'meteo_orange_ecart_points';
    case DELAI_COURRIER_LETTRE = 'delai_courrier_lettre';
    case DELAI_COURRIER_INVITATION = 'delai_courrier_invitation';
    case DELAI_COURRIER_NOTE_SERVICE = 'delai_courrier_note_service';
    case DELAI_COURRIER_FACTURE = 'delai_courrier_facture';
    case DELAI_COURRIER_RAPPORT_DISTRICT = 'delai_courrier_rapport_district';
    case DELAI_COURRIER_DEMANDE_STAGE = 'delai_courrier_demande_stage';
    case DELAI_COURRIER_PARTENARIAT = 'delai_courrier_partenariat';
    case DELAI_COURRIER_GUICHET = 'delai_courrier_guichet';
    case DELAI_COURRIER_AUTRE = 'delai_courrier_autre';
    case DELAI_ACCUSE_GUICHET = 'delai_accuse_guichet';
    case AUTH_MAX_ECHECS = 'auth_max_echecs';
    case AUTH_VERROUILLAGE_MINUTES = 'auth_verrouillage_minutes';
    case AUTH_DOUBLE_FACTEUR = 'auth_double_facteur';
    case CRENEAU_DEBUT = 'creneau_debut';
    case CRENEAU_FIN = 'creneau_fin';
    case CRENEAU_DUREE = 'creneau_duree';
    case SAUVEGARDE_CONSERVATION_JOURS = 'sauvegarde_conservation_jours';

    public function defaut(): string
    {
        return match ($this) {
            self::ASSISTANCE_IA => 'true',
            self::EMAIL_ENVOI => 'plateforme@pnsm.ci',
            self::ADRESSE_PROGRAMME => 'Abidjan, Cocody Riviera Palmeraie',
            self::SITE_PROGRAMME => 'https://pnsantementale.ci',
            self::AGE_RETRAITE => '60',
            self::DELAI_RAPPORT_MISSION => '5',
            self::ECHEANCE_RAPPORT_MENSUEL => '5',
            self::SEUIL_ORANGE_POURCENT => '25',
            self::SEUIL_ESCALADE_HEURES => '48',
            self::HORAIRE_ARRIVEE => '08:00',
            self::HORAIRE_DEPART => '17:00',
            self::TELETRAVAIL_ADMIS => 'true',
            self::RESEAUX_POINTAGE => '',
            self::CONGES_ANNUELS => '30',
            self::POIDS_JALONS_PAR_DIRECTION => 'false',
            self::METEO_ROUGE_JALONS_RETARD => '2',
            self::METEO_ROUGE_JOURS_RETARD => '60',
            self::METEO_ROUGE_ECART_POINTS => '45',
            self::METEO_ORANGE_JALONS_RETARD => '1',
            self::METEO_ORANGE_ECART_POINTS => '25',
            self::DELAI_COURRIER_LETTRE => '7',
            self::DELAI_COURRIER_INVITATION => '4',
            self::DELAI_COURRIER_NOTE_SERVICE => '3',
            self::DELAI_COURRIER_FACTURE => '10',
            self::DELAI_COURRIER_RAPPORT_DISTRICT => '10',
            self::DELAI_COURRIER_DEMANDE_STAGE => '7',
            self::DELAI_COURRIER_PARTENARIAT => '10',
            self::DELAI_COURRIER_GUICHET => '2',
            self::DELAI_COURRIER_AUTRE => '7',
            self::DELAI_ACCUSE_GUICHET => '2',
            self::AUTH_MAX_ECHECS => '5',
            self::AUTH_VERROUILLAGE_MINUTES => '15',
            self::AUTH_DOUBLE_FACTEUR => 'false',
            self::CRENEAU_DEBUT => '09:00',
            self::CRENEAU_FIN => '16:00',
            self::CRENEAU_DUREE => '30',
            self::SAUVEGARDE_CONSERVATION_JOURS => '14',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::ASSISTANCE_IA => 'Assistance à l\'imputation, à la réponse et à la synthèse (jamais sur un dossier confidentiel)',
            self::EMAIL_ENVOI => 'Adresse d\'envoi des e-mails de la plateforme',
            self::ADRESSE_PROGRAMME => 'Adresse du programme',
            self::SITE_PROGRAMME => 'Site internet du programme',
            self::AGE_RETRAITE => 'Âge légal de départ à la retraite (années)',
            self::DELAI_RAPPORT_MISSION => 'Délai de dépôt du rapport de mission (jours ouvrés après le retour)',
            self::ECHEANCE_RAPPORT_MENSUEL => 'Jour du mois d\'échéance du rapport mensuel',
            self::SEUIL_ORANGE_POURCENT => 'Part du délai restant sous laquelle un dossier passe à l\'orange (%)',
            self::SEUIL_ESCALADE_HEURES => 'Retard au-delà duquel un dossier est escaladé au contrôle interne (heures)',
            self::HORAIRE_ARRIVEE => 'Heure d\'arrivée de référence (HH:MM) : au-delà, le pointage est en retard',
            self::HORAIRE_DEPART => 'Heure de départ de référence (HH:MM)',
            self::TELETRAVAIL_ADMIS => 'Le télétravail est un statut de présence admis',
            self::RESEAUX_POINTAGE => 'Adresses ou réseaux (CIDR) du siège et de l\'annexe, séparés par des virgules ; vide : pas de contrôle du réseau',
            self::CONGES_ANNUELS => 'Jours ouvrés de congé annuel par agent et par an',
            self::POIDS_JALONS_PAR_DIRECTION => 'Le poids des jalons est fixé par la Direction (sinon par le responsable de projet)',
            self::METEO_ROUGE_JALONS_RETARD => 'Météo d\'un projet : nombre de jalons en retard qui la met au rouge',
            self::METEO_ROUGE_JOURS_RETARD => 'Météo d\'un projet : jours de retard d\'un jalon qui la mettent au rouge',
            self::METEO_ROUGE_ECART_POINTS => 'Météo d\'un projet : écart d\'avancement sur le calendrier (points) qui la met au rouge',
            self::METEO_ORANGE_JALONS_RETARD => 'Météo d\'un projet : nombre de jalons en retard qui la met à l\'orange',
            self::METEO_ORANGE_ECART_POINTS => 'Météo d\'un projet : écart d\'avancement sur le calendrier (points) qui la met à l\'orange',
            self::DELAI_COURRIER_LETTRE => 'Délai de traitement — Lettre (jours ouvrés)',
            self::DELAI_COURRIER_INVITATION => 'Délai de traitement — Invitation (jours ouvrés)',
            self::DELAI_COURRIER_NOTE_SERVICE => 'Délai de traitement — Note de service (jours ouvrés)',
            self::DELAI_COURRIER_FACTURE => 'Délai de traitement — Facture (jours ouvrés)',
            self::DELAI_COURRIER_RAPPORT_DISTRICT => 'Délai de traitement — Rapport de district (jours ouvrés)',
            self::DELAI_COURRIER_DEMANDE_STAGE => 'Délai de traitement — Demande de stage (jours ouvrés)',
            self::DELAI_COURRIER_PARTENARIAT => 'Délai de traitement — Demande de partenariat (jours ouvrés)',
            self::DELAI_COURRIER_GUICHET => 'Délai de traitement — Demande du guichet (accusé de traitement) (jours ouvrés)',
            self::DELAI_COURRIER_AUTRE => 'Délai de traitement — Autre courrier (jours ouvrés)',
            self::DELAI_ACCUSE_GUICHET => 'Guichet public : délai avant alerte sur une demande non prise en charge (jours ouvrés)',
            self::AUTH_MAX_ECHECS => 'Connexion : nombre d\'échecs avant verrouillage du compte',
            self::AUTH_VERROUILLAGE_MINUTES => 'Connexion : durée du verrouillage du compte (minutes)',
            self::AUTH_DOUBLE_FACTEUR => 'Double authentification par e-mail (Directeur, adjointe, administrateurs, secrétariat central)',
            self::CRENEAU_DEBUT => 'Rendez-vous du guichet public : heure d\'ouverture des créneaux',
            self::CRENEAU_FIN => 'Rendez-vous du guichet public : heure de fermeture des créneaux',
            self::CRENEAU_DUREE => 'Rendez-vous du guichet public : durée d\'un créneau (minutes)',
            self::SAUVEGARDE_CONSERVATION_JOURS => 'Sauvegardes : nombre de jours pendant lesquels on les conserve (les trois dernières sont toujours gardées)',
        };
    }

    /**
     * Contrôle de format selon le type attendu de la valeur.
     */
    public function estValide(string $valeur): bool
    {
        return match ($this) {
            self::ASSISTANCE_IA, self::AUTH_DOUBLE_FACTEUR, self::TELETRAVAIL_ADMIS, self::POIDS_JALONS_PAR_DIRECTION => \in_array($valeur, ['true', 'false'], true),
            self::HORAIRE_ARRIVEE, self::HORAIRE_DEPART, self::CRENEAU_DEBUT, self::CRENEAU_FIN => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $valeur) === 1,
            self::RESEAUX_POINTAGE => $valeur === '' || !array_filter(array_map('trim', explode(',', $valeur)), static fn (string $r) => !\Symfony\Component\HttpFoundation\IpUtils::isIpv4(explode('/', $r)[0]) && !\Symfony\Component\HttpFoundation\IpUtils::isIpv6(explode('/', $r)[0])),
            self::AGE_RETRAITE, self::DELAI_RAPPORT_MISSION, self::SEUIL_ESCALADE_HEURES, self::SAUVEGARDE_CONSERVATION_JOURS => ctype_digit($valeur) && (int) $valeur > 0,
            self::ECHEANCE_RAPPORT_MENSUEL => ctype_digit($valeur) && (int) $valeur >= 1 && (int) $valeur <= 28,
            self::SEUIL_ORANGE_POURCENT => ctype_digit($valeur) && (int) $valeur >= 1 && (int) $valeur <= 99,
            self::EMAIL_ENVOI => filter_var($valeur, FILTER_VALIDATE_EMAIL) !== false,
            self::SITE_PROGRAMME => filter_var($valeur, FILTER_VALIDATE_URL) !== false,
            self::ADRESSE_PROGRAMME => trim($valeur) !== '',
            default => ctype_digit($valeur) && (int) $valeur > 0, // délais de traitement des courriers
        };
    }
}
