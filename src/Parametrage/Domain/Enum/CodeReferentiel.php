<?php

namespace App\Parametrage\Domain\Enum;

use App\Shared\Domain\Exception\DomainException;

/**
 * Listes de valeurs que le programme peut faire évoluer sans toucher au code : on ajoute, on renomme, on désactive.
 * Une valeur désactivée n'est plus proposée mais reste lisible dans les anciens dossiers.
 */
enum CodeReferentiel: string
{
    case TYPE_REUNION = 'type-reunion';
    case TYPE_RAPPORT = 'type-rapport';
    case PILIER_STRATEGIQUE = 'pilier-strategique';
    case TYPE_ORGANISATION = 'type-organisation';
    case CATEGORIE_DOCUMENT = 'categorie-document';
    case TYPE_DEMANDE_GUICHET = 'type-demande-guichet';
    case QUALIFICATION_DEMANDE = 'qualification-demande';

    public function libelle(): string
    {
        return match ($this) {
            self::TYPE_REUNION => 'Types de réunion',
            self::TYPE_RAPPORT => 'Types de rapport',
            self::PILIER_STRATEGIQUE => 'Piliers stratégiques',
            self::TYPE_ORGANISATION => 'Types d\'organisation',
            self::CATEGORIE_DOCUMENT => 'Catégories de documents',
            self::TYPE_DEMANDE_GUICHET => 'Types de demande du guichet public',
            self::QUALIFICATION_DEMANDE => 'Qualifications des demandes du guichet',
        };
    }

    /**
     * Valeurs préchargées : code => [libellé, meta].
     *
     * @return array<string, array{0: string, 1: array<string, mixed>|null}>
     */
    public function valeursInitiales(): array
    {
        $canevas = [
            ['code' => 'activites', 'libelle' => 'Activités réalisées'],
            ['code' => 'resultats', 'libelle' => 'Résultats et indicateurs'],
            ['code' => 'difficultes', 'libelle' => 'Difficultés rencontrées'],
            ['code' => 'perspectives', 'libelle' => 'Perspectives'],
        ];
        $pole = static fn (array $echeance, ?string $periodicite = null): array => ['circuit' => 'POLE', 'rubriques' => $canevas, 'echeance' => $echeance, 'periodicite' => $periodicite];
        $direction = static fn (array $echeance, ?string $periodicite = null): array => ['circuit' => 'DIRECTION', 'rubriques' => $canevas, 'echeance' => $echeance, 'periodicite' => $periodicite];

        return match ($this) {
            self::TYPE_REUNION => [
                'DIRECTION' => ['Réunion de direction', null], 'TECHNIQUE_POLE' => ['Réunion technique de pôle', null], 'INTERNE' => ['Réunion interne', null],
                'PARTENAIRES' => ['Réunion avec les partenaires', null], 'EXTRAORDINAIRE' => ['Réunion extraordinaire', null], 'EXTERIEURE' => ['Réunion extérieure', null],
            ],
            // Échéances : voir la partie 9 du cahier des charges. `MENSUEL` suit le paramètre « jour d'échéance du rapport mensuel ».
            self::TYPE_RAPPORT => [
                'MENSUEL_POLE' => ['Rapport mensuel de pôle', $pole(['mode' => 'MENSUEL', 'decalageJours' => 0], 'MENSUELLE')],
                'MENSUEL_DIRECTION' => ['Rapport mensuel de la Direction', $direction(['mode' => 'MENSUEL', 'decalageJours' => 5], 'MENSUELLE')],
                'TRIMESTRIEL' => ['Rapport trimestriel', $direction(['mode' => 'JOUR_MOIS_SUIVANT', 'jour' => 15], 'TRIMESTRIELLE')],
                'ANNUEL' => ['Rapport annuel', $direction(['mode' => 'JOUR_ANNEE_SUIVANTE', 'mois' => 1, 'jour' => 31], 'ANNUELLE')],
                'MISSION' => ['Rapport de mission', $pole(['mode' => 'JOURS_OUVRES', 'jours' => 10])],
                'BAILLEUR' => ['Rapport à un bailleur', $pole(['mode' => 'JOURS_OUVRES', 'jours' => 10])],
                'PONCTUEL' => ['Rapport ponctuel', $pole(['mode' => 'JOURS_OUVRES', 'jours' => 10])],
            ],
            self::PILIER_STRATEGIQUE => [
                'GOUVERNANCE' => ['Gouvernance', null], 'FINANCEMENT' => ['Financement', null], 'RESSOURCES_HUMAINES' => ['Ressources humaines', null],
                'INFRASTRUCTURES' => ['Infrastructures et équipements', null], 'MEDICAMENTS' => ['Médicaments', null],
                'COMMUNICATION' => ['Communication et promotion', null], 'MULTISECTORIALITE' => ['Multisectorialité', null],
            ],
            // Types à faire valider par le programme.
            self::TYPE_ORGANISATION => [
                'MINISTERE' => ['Ministère ou institution publique', null], 'STRUCTURE_SANTE' => ['Structure de santé', null],
                'PARTENAIRE_FINANCIER' => ['Partenaire technique et financier', null], 'ONG' => ['ONG ou association', null],
                'ACADEMIQUE' => ['Université ou école', null], 'ASSOCIATION' => ['Association', null], 'INSTITUTION' => ['Institution', null],
                'ENTREPRISE' => ['Entreprise', null], 'ORG_INTERNATIONALE' => ['Organisation internationale', null], 'PARTICULIER' => ['Particulier', null], 'AUTRE' => ['Autre', null],
            ],
            // Catégories à faire valider par le programme.
            self::CATEGORIE_DOCUMENT => [
                'TEXTE_REFERENCE' => ['Texte de référence', null], 'PROCEDURE' => ['Procédure', null], 'GUIDE' => ['Guide', null],
                'MODELE' => ['Modèle officiel', null], 'CANEVAS_BAILLEUR' => ['Canevas de bailleur', null], 'AUTRE' => ['Autre', null],
            ],
            // Types et champs spécifiques à faire valider par le programme : meta.champs = champs demandés en plus du formulaire commun.
            self::TYPE_DEMANDE_GUICHET => [
                'STAGE' => ['Demande de stage', ['champs' => [['code' => 'ecole', 'libelle' => 'École ou université', 'obligatoire' => true], ['code' => 'niveau', 'libelle' => 'Niveau d\'études', 'obligatoire' => true], ['code' => 'duree', 'libelle' => 'Durée souhaitée', 'obligatoire' => false]]]],
                'APPUI_TECHNIQUE' => ['Demande d\'appui technique', ['champs' => [['code' => 'domaine', 'libelle' => 'Domaine d\'appui', 'obligatoire' => true]]]],
                'PARTENARIAT' => ['Proposition de partenariat', ['champs' => [['code' => 'domaine', 'libelle' => 'Domaine de collaboration', 'obligatoire' => false]]]],
                'INVITATION' => ['Invitation', ['champs' => [['code' => 'date_evenement', 'libelle' => 'Date de l\'événement', 'obligatoire' => true], ['code' => 'lieu', 'libelle' => 'Lieu', 'obligatoire' => false]]]],
                'INFORMATION' => ['Demande d\'information', null],
                'RECLAMATION' => ['Réclamation', null],
                'AUTRE' => ['Autre demande', null],
            ],
            self::QUALIFICATION_DEMANDE => [
                'INFORMATION' => ['Information', null], 'TECHNIQUE' => ['Technique', null], 'ADMINISTRATIVE' => ['Administrative', null],
                'PARTENARIAT' => ['Partenariat', null], 'RECLAMATION' => ['Réclamation', null],
            ],
        };
    }

    public static function depuisUrl(string $valeur): self
    {
        return self::tryFrom($valeur) ?? throw new DomainException('Référentiel inconnu : ' . $valeur, 404);
    }
}
