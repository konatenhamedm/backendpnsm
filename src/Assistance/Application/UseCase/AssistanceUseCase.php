<?php

namespace App\Assistance\Application\UseCase;

use App\Assistance\Application\Service\Assistant;
use App\Courrier\Application\Service\VisibiliteService;
use App\Courrier\Domain\Entity\Courrier;
use App\Courrier\Domain\Enum\MentionImputation;
use App\Courrier\Domain\Enum\TypeCourrier;
use App\Courrier\Domain\Repository\CourrierRepositoryInterface;
use App\Fichier\Domain\Repository\FichierRepositoryInterface;
use App\Organisation\Domain\Entity\Unite;
use App\Organisation\Domain\Repository\UniteRepositoryInterface;
use App\Rapport\Application\Service\RapportVisibiliteService;
use App\Rapport\Domain\Repository\RapportRepositoryInterface;
use App\Security\Application\Service\AuditLogger;
use App\Security\Domain\Entity\Utilisateur;

/**
 * Propositions de l'assistance : fiche d'imputation, projet de réponse, lecture d'un scan, résumé de rapport.
 * Le résultat n'est jamais enregistré ici : l'agent relit, corrige et valide dans le formulaire habituel.
 */
class AssistanceUseCase
{
    private const SYSTEME = 'Tu es l\'assistant du secrétariat du Programme National de Santé Mentale (PNSM) de Côte d\'Ivoire. '
        . 'Tu écris en français administratif clair et sobre. Tu proposes, tu ne décides pas : l\'agent relira ta proposition. '
        . 'N\'invente aucun fait, aucun chiffre, aucune référence : si une information manque, dis-le.';

    public function __construct(
        private readonly Assistant $assistant,
        private readonly CourrierRepositoryInterface $courriers,
        private readonly VisibiliteService $courrierVisibilite,
        private readonly UniteRepositoryInterface $unites,
        private readonly FichierRepositoryInterface $fichiers,
        private readonly RapportRepositoryInterface $rapports,
        private readonly RapportVisibiliteService $rapportVisibilite,
        private readonly AuditLogger $audit,
    ) {
    }

    /**
     * @return array{disponible: bool, raison: ?string}
     */
    public function etat(): array
    {
        return $this->assistant->etat();
    }

    /**
     * Proposition de fiche d'imputation pour un courrier arrivé.
     *
     * @return array<string, mixed>
     */
    public function imputation(int $courrierId, Utilisateur $acteur): array
    {
        $c = $this->courrier($courrierId, $acteur);
        $unites = implode("\n", array_map(static fn (Unite $u) => sprintf('- %d : %s', $u->getId(), $u->getNom()), $this->unites->findAllOrdered()));
        $mentions = implode(', ', array_map(static fn (MentionImputation $m) => $m->value, MentionImputation::cases()));
        $demande = $this->fiche($c) . "\n\nPôles du programme :\n" . $unites . "\n\nMentions possibles : " . $mentions . "\n\n"
            . 'Propose l\'imputation de ce courrier. Réponds uniquement par un objet JSON : '
            . '{"piloteUniteId": <identifiant du pôle qui pilote ou null>, "copieUniteIds": [<pôles en copie>], "mentions": [<mentions retenues>], "delaiJours": <jours ouvrés ou null>, "instructions": "<consignes au pilote, 1 à 3 phrases>", "justification": "<pourquoi, en une phrase>"}.';
        $d = Assistant::json($this->assistant->demander(self::SYSTEME, $demande, $c->getScan() ? [$c->getScan()] : [], 800));
        $this->audit->log('assistance.imputation', 'Courrier', $courrierId);
        $valides = array_map(static fn (Unite $u) => $u->getId(), $this->unites->findAllOrdered());

        return [
            'piloteUniteId' => \in_array($d['piloteUniteId'] ?? null, $valides, true) ? $d['piloteUniteId'] : null,
            'copieUniteIds' => array_values(array_filter((array) ($d['copieUniteIds'] ?? []), static fn ($i) => \in_array($i, $valides, true))),
            'mentions' => array_values(array_filter((array) ($d['mentions'] ?? []), static fn ($m) => MentionImputation::tryFrom((string) $m) !== null)),
            'delaiJours' => isset($d['delaiJours']) && (int) $d['delaiJours'] > 0 ? (int) $d['delaiJours'] : null,
            'instructions' => (string) ($d['instructions'] ?? ''), 'justification' => (string) ($d['justification'] ?? ''),
        ];
    }

    /**
     * Premier projet de réponse à un courrier arrivé (corps de lettre, sans en-tête ni signature).
     *
     * @return array{texte: string}
     */
    public function reponse(int $courrierId, ?string $consignes, Utilisateur $acteur): array
    {
        $c = $this->courrier($courrierId, $acteur);
        $demande = $this->fiche($c) . ($consignes ? "\n\nConsignes de l'agent : " . $consignes : '') . "\n\n"
            . 'Rédige un projet de réponse officielle à ce courrier : formule d\'appel, corps en deux ou trois paragraphes, formule de politesse. '
            . 'Pas d\'en-tête ni de bloc de signature (la plateforme les ajoute). Mets entre crochets [ ] ce que l\'agent doit compléter.';
        $texte = $this->assistant->demander(self::SYSTEME, $demande, $c->getScan() ? [$c->getScan()] : [], 1200);
        $this->audit->log('assistance.reponse', 'Courrier', $courrierId);

        return ['texte' => $texte];
    }

    /**
     * Lecture d'un scan déposé : propose expéditeur, objet, dates et type. Sert à préremplir l'enregistrement.
     *
     * @return array<string, mixed>
     */
    public function lireScan(string $fichierId, bool $confidentiel, Utilisateur $acteur): array
    {
        $this->assistant->interdireSiConfidentiel($confidentiel);
        $fichier = $this->fichiers->getByUuid($fichierId);
        $types = implode(', ', array_map(static fn (TypeCourrier $t) => $t->value, TypeCourrier::cases()));
        $demande = 'Voici un courrier reçu, numérisé. Lis-le et réponds uniquement par un objet JSON : '
            . '{"expediteur": "<organisme ou personne qui écrit>", "objet": "<objet du courrier en une phrase>", "referenceExterne": "<référence portée par le courrier ou null>", "dateOrigine": "<AAAA-MM-JJ ou null>", "type": "<un de : ' . $types . '>", "urgent": <true|false>}. '
            . 'Mets null pour ce que tu ne lis pas avec certitude.';
        $d = Assistant::json($this->assistant->demander(self::SYSTEME, $demande, [$fichier], 600));
        $this->audit->log('assistance.lecture_scan', 'Fichier', null);
        $date = (string) ($d['dateOrigine'] ?? '');

        return [
            'expediteur' => $d['expediteur'] ?? null, 'objet' => $d['objet'] ?? null, 'referenceExterne' => $d['referenceExterne'] ?? null,
            'dateOrigine' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && $date <= date('Y-m-d') ? $date : null,
            'type' => TypeCourrier::tryFrom((string) ($d['type'] ?? ''))?->value, 'urgent' => (bool) ($d['urgent'] ?? false),
        ];
    }

    /**
     * Résumé d'un rapport (et des rapports qu'il consolide) pour préparer la synthèse.
     *
     * @return array{texte: string}
     */
    public function resumeRapport(int $rapportId, Utilisateur $acteur): array
    {
        $r = $this->rapports->getVisible($rapportId, $this->rapportVisibilite->pour($acteur));
        $bloc = static function ($rapport): string {
            $texte = sprintf("### %s — %s (%s)\n", $rapport->getTitre(), $rapport->getUnite()->getNom(), $rapport->getPeriodeDebut()->format('d/m/Y') . ' au ' . $rapport->getPeriodeFin()->format('d/m/Y'));
            foreach ($rapport->getRubriques() as $rub) {
                $texte .= sprintf("%s : %s\n", $rub['libelle'], trim($rapport->getContenu()[$rub['code']] ?? '') ?: '(vide)');
            }

            return $texte;
        };
        $matiere = $bloc($r) . implode("\n", array_map($bloc, $r->getSources()->toArray()));
        $demande = $matiere . "\n\nRésume ce contenu pour la Direction : activités réalisées, résultats et indicateurs, difficultés, perspectives. "
            . 'Une demi-page au plus, sous forme de courts paragraphes. Ne rapporte que ce qui est écrit ci-dessus.';
        $texte = $this->assistant->demander(self::SYSTEME, $demande, [], 1000);
        $this->audit->log('assistance.resume_rapport', 'Rapport', $rapportId);

        return ['texte' => $texte];
    }

    private function courrier(int $id, Utilisateur $acteur): Courrier
    {
        $c = $this->courriers->getVisible($id, $this->courrierVisibilite->pour($acteur));
        $this->assistant->interdireSiConfidentiel($c->isConfidentiel());

        return $c;
    }

    private function fiche(Courrier $c): string
    {
        return sprintf("Courrier %s\nType : %s\nCorrespondant : %s\nObjet : %s%s%s\n(Le scan du courrier est joint s'il est lisible.)",
            $c->getReference(), $c->getType()->value, $c->getCorrespondant(), $c->getObjet(),
            $c->getReferenceExterne() ? "\nRéférence d'origine : " . $c->getReferenceExterne() : '', $c->getCorps() ? "\nTexte : " . $c->getCorps() : '');
    }
}
