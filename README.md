# PNSM 360 — Backend

API Symfony 7.4 / PHP 8.4 / PostgreSQL du Programme National de Santé Mentale (Côte d'Ivoire).

## Architecture

Contextes métier dans `src/<Contexte>/` : `Domain` (entités, enums, interfaces de dépôts, services métier),
`Application` (DTO, use cases, services), `Infrastructure` (persistance, sécurité), `UI` (contrôleurs, commandes, subscribers).

| Contexte | Contenu |
|---|---|
| `Shared` | enveloppe JSON `{code,message,data,errors,meta}`, exceptions, gestion d'erreurs globale, numérotation (`PNSM/ARR/2026/00001`) |
| `Security` | comptes, JWT, 14 rôles, matrice de droits en base, **délégations** (intérim), journal d'audit |
| `Organisation` | unités/pôles, dossiers agents, **périmètre** calculé depuis les attributions de rôles |
| `Parametrage` | paramètres (dont les délais par type de courrier), jours fériés, jours ouvrés, couleurs d'échéance |
| `Circuit` | **moteur unique** des circuits de validation : étapes, rôles, motifs, séparation des tâches, historique |
| `Fichier` | dépôt des pièces (PDF/images, 20 Mo), stockage interchangeable |
| `Notification` | cloche, notifications par rubrique, e-mail immédiat ou récapitulatif de 17 h |
| `Planification` | tâches automatiques (heure d'Abidjan), journal des exécutions, administration |
| `Projet` | M8 : portefeuille, jalons pondérés, avancement et météo calculés (seuils paramétrables), liens vers missions, réunions et rapports |
| `Rapport` | M7 : rapports sur canevas dynamique, deux circuits (pôle, Direction), versions et différences, consolidation, contrôle, décision du Directeur, échéancier |
| `Reunion` | M6 : planification, convocation, séance, liste de présence par QR public (sans compte), compte rendu validé par le Directeur, décisions suivies et signalées en retard |
| `Presence` | M5 : pointage (réseau, QR du jour, télétravail), tableau du jour par pôle, taux de présence/activité, absences (circuit avis → vérification → décision), solde de congés |
| `Mission` | M4 : demande, validation du pôle, ordre signé, départs/retours automatiques, rapport, photos, baromètre |
| `Courrier` | M3 : arrivée, imputation, réimputation, traitement, visa, signature, clôture, départ |

API : `/api/v1/...` (documentation OpenAPI : `/api/doc`).

Un nouveau circuit = une classe `CircuitDefinition` (étapes + rôles) : le moteur la découvre seul.
Les droits se vérifient à trois niveaux : matrice rôle × module × action (`#[RequiresPermission]`),
rôle du circuit à l'étape (délégation comprise), règle propre au dossier (pilote, pôle, confidentialité).

Droits : `#[RequiresPermission(ModuleCode::M3, PermissionAction::C)]` sur une action de contrôleur.

## Démarrage

```bash
composer install
cp .env .env.local            # renseigner DATABASE_URL, APP_SECRET, JWT_SECRET
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate -n
php bin/console app:initialiser
php bin/console doctrine:fixtures:load -n   # comptes de démo (mot de passe : Pnsm360!demo)
# repartir de zéro : doctrine:database:drop --force && doctrine:database:create && doctrine:migrations:migrate -n
symfony serve   # ou php -S 127.0.0.1:8000 -t public
```

Tâches automatiques : `php bin/console messenger:consume scheduler_pnsm -vv` (à garder en service, ex. supervisor) ;
`php bin/console debug:scheduler` liste les horaires. Une tâche = une classe `TacheAutomatique` dans son module.

Journal technique : `var/log/<environnement>.log` (erreurs serveur avec la classe, la route et le fichier:ligne ; niveau réglable par `LOG_LEVEL`, `warning` par défaut). Le fichier grossit sans rotation : à faire tourner avec `logrotate` en production. Il ne contient ni mot de passe ni jeton.

Documentation OpenAPI : `/api/doc`. Tests : `vendor/bin/phpunit`.

## Sauvegarde et restauration

Chaque nuit à 2 h (tâche `sauvegarde_quotidienne`, planificateur actif requis), un dossier daté est créé dans
`BACKUP_DIR` (défaut `var/backups/`) : `base.dump` (pg_dump, format custom), `fichiers.tar.gz` (`var/storage`) et
`manifeste.json` (tailles et empreintes). Rétention : paramètre `sauvegarde_conservation_jours` (14 par défaut, les 3 dernières toujours gardées).
`pg_dump` doit être de la même version que le serveur (`PG_DUMP_BIN` dans `.env.local` sinon). Copiez régulièrement le dossier **hors du serveur**.

Restauration (application arrêtée, sauvegarde vérifiée dans Administration › Tâches) :

```bash
S=var/backups/AAAAMMJJ_HHMMSS
# 1. base : recréer une base vide puis restaurer
dropdb NOM_BASE && createdb NOM_BASE
pg_restore --no-owner --dbname=NOM_BASE "$S/base.dump"     # même version de pg_restore que le serveur
# 2. fichiers : remplacer var/storage
mv var/storage var/storage.avant && mkdir var/storage && tar -xzf "$S/fichiers.tar.gz" -C var/storage
# 3. contrôle puis redémarrage
php bin/console doctrine:migrations:status && php bin/console cache:clear
```

Les identifiants de connexion viennent de `DATABASE_URL` (`.env.local`) ; `.env.local` n'est pas sauvegardé : conservez-le séparément et en lieu sûr.

## À valider avec le métier

- Colonnes de la matrice non visibles dans le cahier des charges (ADMIN, PILOTAGE, RESP_PROJET, AGENT, STAGIAIRE) : valeurs proposées.
- Circuit courrier : qui clôture (proposé : secrétariat central), qui annule (Directeur, secrétariat central), accusé de réception non bloquant.
- Visa du courrier départ : valeur « V » ajoutée en M3 pour Directeur, adjoint et responsable de pôle.
- Mission : une étape « à signer » s'intercale entre la validation du pôle et l'ordre signé ; le visa de la DAF n'est pas requis ; la mission est « terminée » à sa date de fin ; justificatifs réservés à la DAF, Direction et contrôle.
- Reste à construire : décharge PDF avec QR code, M1, M2, M5 à M11, notifications, tâches planifiées.
- Présences : horaire 08:00–17:00, télétravail admis, réseaux autorisés au pointage (`RESEAUX_POINTAGE`, vide = non contrôlé), 30 jours de congés/an : tous paramétrables. Circuit d'absence en 3 étapes (avis du pôle, vérification SC/RH avec contrôle du solde, décision du Directeur) ; arrêt de travail accordé dès son dépôt avec justificatif. Taux = jours de présence (bureau ou télétravail) ÷ (effectif × jours ouvrés) ; l'activité y ajoute missions et ateliers. Droit `C` de M5 donné à AGENT/STAGIAIRE (proposition).
- Réunions : types figés (direction, technique de pôle, interne, partenaires, extraordinaire, extérieure) ; le compte rendu est validé par le Directeur (valider/renvoyer), l'organisateur conduit les autres étapes ; la signature de présence est ouverte uniquement séance en cours (page publique `/presence/:code`, champs nom, structure, fonction, contact, signature PNG, matricule optionnel). Export PDF de la liste de présence : à faire avec les autres PDF.
- Référentiels dynamiques (`/referentiels/{type-reunion|type-rapport|pilier-strategique}`, administrés par `/referentiels/{ref}` POST/PUT) : types de réunion, types de rapport (circuit POLE ou DIRECTION, rubriques du canevas, règle d'échéance dans `meta`) et piliers stratégiques. Valeurs préchargées à titre indicatif, à remplacer par celles du programme ; une valeur désactivée reste lisible dans les anciens dossiers. Le canevas et le circuit d'un rapport sont figés à sa création.
- Rapports : les échéances suivent la partie 9 (mensuel de pôle le 5 du mois suivant, mensuel Direction +5 jours, trimestriel le 15, annuel le 31 janvier, autres 10 jours ouvrés). Le Directeur rejette avec motif vers « brouillon », « validé par le pôle » ou « consolidé ». L'assistant de résumé n'est pas implémenté. Droit « Lire » de M7 ajouté aux agents, stagiaires, responsables, suivi-évaluation et archiviste (la visibilité reste limitée au périmètre).
- Projets : avancement = poids des jalons terminés + moitié des jalons en cours ; total des poids à 100 % exigé au démarrage ; météo selon les seuils des paramètres `meteo_*` (rouge : 2 jalons en retard, 60 jours de retard ou 45 points d'écart sur le calendrier ; orange : 1 jalon, suspension ou 25 points). Le paramètre `poids_jalons_par_direction` (faux par défaut) décide si les poids sont fixés par la Direction ou par le responsable du projet. Les documents se rattacheront aux projets avec le module M10.
