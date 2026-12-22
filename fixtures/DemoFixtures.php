<?php

namespace App\DataFixtures;

use App\Organisation\Domain\Entity\Agent;
use App\Organisation\Domain\Entity\Unite;
use App\Organisation\Domain\Enum\Site;
use App\Organisation\Domain\Enum\StatutAgent;
use App\Organisation\Domain\Enum\UniteType;
use App\Parametrage\Application\Service\ParametreService;
use App\Security\Application\Service\SecuritySeeder;
use App\Security\Domain\Entity\Role;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Entity\UtilisateurRole;
use App\Security\Domain\Enum\RoleCode;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Données de démonstration : les 15 unités et les 12 comptes de la maquette fonctionnelle.
 * Mot de passe commun de démonstration : « Pnsm360!demo ».
 */
class DemoFixtures extends Fixture
{
    private const MOT_DE_PASSE = 'Pnsm360!demo';

    private const D = UniteType::DIRECTION;
    private const A = UniteType::SERVICE_APPUI;
    private const P = UniteType::POLE_TECHNIQUE;

    /** code => [nom, type, site] */
    private const UNITES = [
        'DIR' => ['Direction', self::D, Site::SIEGE],
        'SEB' => ['Secrétariat d\'en bas', self::A, Site::SIEGE],
        'SEC' => ['Secrétariat central', self::A, Site::SIEGE],
        'DAF' => ['Direction administrative et financière', self::A, Site::SIEGE],
        'RH' => ['Ressources humaines', self::A, Site::SIEGE],
        'INFO' => ['Informatique-communication', self::A, Site::SIEGE],
        'ARCH' => ['Archives', self::A, Site::SIEGE],
        'SE' => ['Suivi-évaluation', self::A, Site::SIEGE],
        'PME' => ['Pôle Mère – Enfant', self::P, Site::SIEGE],
        'PAJ' => ['Pôle Santé mentale Adolescents et Jeunes', self::P, Site::SIEGE],
        'PAPA' => ['Pôle Santé mentale Adultes et Personnes âgées', self::P, Site::SIEGE],
        'PTRAV' => ['Pôle Santé mentale au Travail et Gestion du Stress', self::P, Site::ANNEXE],
        'PSMSPS' => ['Pôle Intégration SMSPS / VIH, TB et Populations clés', self::P, Site::SIEGE],
        'CUMP' => ['Cellule d\'Urgence Médico-Psychologique (CUMP)', self::P, Site::SIEGE],
        'PPHARMA' => ['Pôle Activité Pharmaceutique et Suivi Logistique', self::P, Site::SIEGE],
    ];

    /** [email, nom, prénoms, unité, matricule, naissance, fonction, rôles, est responsable de l'unité] */
    private const COMPTES = [
        ['medard.koua@pnsm.ci', 'Koua', 'Médard', 'DIR', '300000-A', '1995-01-01', 'Directeur Coordonnateur', [RoleCode::DIRECTEUR], true],
        ['akissi.lobochi@pnsm.ci', 'Akissi', 'Lobochi', 'PTRAV', '301373-B', '1984-06-08', 'Adjointe du Directeur', [RoleCode::ADJOINT, RoleCode::RESP_POLE], true],
        ['brou@pnsm.ci', 'Brou', 'Dr', 'DIR', '302746-C', '1973-11-15', 'Contrôle et veille', [RoleCode::CONTROLEUR, RoleCode::ADMIN], false],
        ['korandji@pnsm.ci', 'Korandji', 'Dr', 'INFO', '304119-D', '1987-04-22', 'Administrateur de la plateforme', [RoleCode::ADMIN], true],
        ['alice.gnoutou@pnsm.ci', 'Gnoutou', 'Alice épse Morokant', 'SEC', '305492-E', '1967-04-15', 'Cheffe du secrétariat central', [RoleCode::SECR_CENTRAL], true],
        ['adjoua.koffi@pnsm.ci', 'Koffi', 'Adjoua Rachelle', 'SEB', '306015-F', '1990-02-10', 'Agent d\'accueil', [RoleCode::SECR_ACCUEIL], true],
        ['anvoh@pnsm.ci', 'Anvoh', 'M.', 'SE', '307201-G', '1966-09-15', 'Chargé du suivi-évaluation', [RoleCode::SUIVI_EVAL], true],
        ['drame@pnsm.ci', 'Dramé', 'M.', 'RH', '308120-H', '1981-03-03', 'Responsable des ressources humaines', [RoleCode::RH], true],
        ['kone@pnsm.ci', 'Koné', 'M.', 'ARCH', '309044-J', '1979-07-21', 'Archiviste', [RoleCode::ARCHIVISTE], true],
        ['mobio@pnsm.ci', 'Mobio', 'Dr', 'PME', '310377-K', '1982-12-01', 'Responsable du pôle Mère – Enfant', [RoleCode::RESP_POLE], true],
        ['serge.kouakou@pnsm.ci', 'Kouakou', 'Serge Olivier', 'PME', '337071-H', '1973-04-01', 'Psychologue, chargé de programme', [RoleCode::RESP_PROJET], false],
    ];

    public function __construct(
        private readonly SecuritySeeder $seeder,
        private readonly ParametreService $parametres,
        private readonly UserPasswordHasherInterface $hasher,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $this->seeder->initialiser();
        $this->parametres->initialiser();

        $unites = [];
        foreach (self::UNITES as $code => [$nom, $type, $site]) {
            $manager->persist($unites[$code] = new Unite($code, $nom, $type, $site));
        }

        foreach (self::COMPTES as [$email, $nom, $prenoms, $codeUnite, $matricule, $naissance, $fonction, $roles, $responsable]) {
            $compte = $this->creerCompte($manager, $email, $nom, $prenoms, $roles);

            $agent = new Agent($matricule, $nom, $prenoms, $unites[$codeUnite], StatutAgent::FONCTIONNAIRE, $unites[$codeUnite]->getSite(), new \DateTimeImmutable($naissance));
            $agent->modifier($nom, $prenoms, $unites[$codeUnite], StatutAgent::FONCTIONNAIRE, $unites[$codeUnite]->getSite(), new \DateTimeImmutable($naissance), $fonction, 'A', null, null, null, $email, null);
            $agent->rattacherCompte($compte);
            $manager->persist($agent);

            if ($responsable) {
                $unites[$codeUnite]->modifier($unites[$codeUnite]->getNom(), $unites[$codeUnite]->getType(), $unites[$codeUnite]->getSite(), $agent);
            }
        }

        $this->creerCompte($manager, 'ange.konan@pnsm.ci', 'Konan', 'Ange Wilfried', [RoleCode::STAGIAIRE]);

        $manager->flush();
    }

    /**
     * @param list<RoleCode> $roles le rôle de base « Agent » est ajouté sauf pour un stagiaire
     */
    private function creerCompte(ObjectManager $manager, string $email, string $nom, string $prenoms, array $roles): Utilisateur
    {
        $compte = new Utilisateur($email, $nom, $prenoms);
        $compte->setPassword($this->hasher->hashPassword($compte, self::MOT_DE_PASSE));

        if (!\in_array(RoleCode::STAGIAIRE, $roles, true)) {
            $roles[] = RoleCode::AGENT;
        }
        $attributions = array_map(
            fn (RoleCode $code) => new UtilisateurRole($compte, $manager->getRepository(Role::class)->findOneBy(['code' => $code])),
            $roles,
        );
        $compte->remplacerAttributions($attributions);
        $manager->persist($compte);

        return $compte;
    }
}
