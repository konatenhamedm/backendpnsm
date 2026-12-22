<?php

namespace App\Edition\Application\UseCase;

use App\Courrier\Application\Service\VisibiliteService;
use App\Courrier\Domain\Entity\Courrier;
use App\Courrier\Domain\Enum\SensCourrier;
use App\Courrier\Domain\Repository\CourrierRepositoryInterface;
use App\Document\Application\UseCase\AttestationUseCase;
use App\Document\Application\UseCase\BonCommandeUseCase;
use App\Document\Application\UseCase\NoteServiceUseCase;
use App\Edition\Application\Service\GabaritOfficiel as G;
use App\Mission\Application\Service\MissionVisibiliteService;
use App\Parametrage\Application\Service\ReferentielService;
use App\Parametrage\Domain\Enum\CodeReferentiel;
use App\Mission\Domain\Repository\MissionRepositoryInterface;
use App\Reunion\Application\Service\ReunionVisibiliteService;
use App\Reunion\Domain\Repository\ReunionRepositoryInterface;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Exception\DomainException;

/**
 * Documents officiels imprimables : toujours produits à la demande, jamais stockés,
 * avec le même contrôle d'accès que la fiche du dossier. Chaque PDF signé porte un QR de vérification publique.
 */
class GenererPdfUseCase
{
    public function __construct(
        private readonly G $gabarit,
        private readonly CourrierRepositoryInterface $courriers,
        private readonly VisibiliteService $courrierVisibilite,
        private readonly MissionRepositoryInterface $missions,
        private readonly MissionVisibiliteService $missionVisibilite,
        private readonly ReunionRepositoryInterface $reunions,
        private readonly ReunionVisibiliteService $reunionVisibilite,
        private readonly NoteServiceUseCase $notes,
        private readonly AttestationUseCase $attestations,
        private readonly BonCommandeUseCase $bons,
        private readonly ReferentielService $piliers,
    ) {
    }

    /**
     * @return array{0: string, 1: string} contenu PDF et nom de fichier
     */
    public function courrierDepart(int $id, Utilisateur $acteur): array
    {
        $c = $this->courriers->getVisible($id, $this->courrierVisibilite->pour($acteur));
        $c->getSens() === SensCourrier::DEPART || throw new DomainException('Seul un courrier départ s\'imprime sur le modèle officiel.', 409);
        $e = G::e(...);

        $contenu = ($c->getSigneAt() === null ? '<div class="projet">PROJET — non signé</div>' : '')
            . '<table class="cles"><tr><td>À</td><td><b>' . $e(implode(' ; ', $c->getDestinataires() ?? [])) . '</b></td></tr><tr><td>Objet</td><td><b>' . $e($c->getObjet()) . '</b></td></tr>'
            . ($c->getCourrierOrigine() ? '<tr><td>Réf. courrier reçu</td><td>' . $e($c->getCourrierOrigine()->getReference()) . '</td></tr>' : '') . '</table><br>'
            . '<div>' . G::paragraphes($c->getCorps()) . '</div>';

        return [$this->gabarit->rendre($this->gabarit->document($c->getReference(), 'Lettre', $contenu, $this->signature($c->getSigneAt(), $c->getSignePar(), $c->getCodeVerification()))), $this->nom($c->getReference())];
    }

    /** Décharge remise au déposant d'un courrier arrivé. */
    public function decharge(int $id, Utilisateur $acteur): array
    {
        $c = $this->courriers->getVisible($id, $this->courrierVisibilite->pour($acteur));
        $c->getSens() === SensCourrier::ARRIVEE || throw new DomainException('La décharge concerne un courrier arrivé.', 409);
        $e = G::e(...);

        $contenu = '<p>Le Programme National de Santé Mentale accuse réception du courrier suivant :</p><table class="cles">'
            . '<tr><td>Référence</td><td><b>' . $e($c->getReference()) . '</b></td></tr>'
            . '<tr><td>Objet</td><td>' . $e($c->getObjet()) . '</td></tr>'
            . '<tr><td>Expéditeur</td><td>' . $e($c->getCorrespondant()) . '</td></tr>'
            . ($c->getReferenceExterne() ? '<tr><td>Référence d\'origine</td><td>' . $e($c->getReferenceExterne()) . '</td></tr>' : '')
            . ($c->getDateOrigine() ? '<tr><td>Date d\'origine</td><td>' . $c->getDateOrigine()->format('d/m/Y') . '</td></tr>' : '')
            . '<tr><td>Pièces</td><td>' . $c->getNombrePieces() . '</td></tr>'
            . '<tr><td>Reçu le</td><td>' . $c->getCreatedAt()->format('d/m/Y à H:i') . '</td></tr>'
            . '<tr><td>Reçu par</td><td>' . $e($c->getCreateur()->getNomComplet()) . '</td></tr></table>';
        $html = $this->gabarit->document($c->getReference(), 'Décharge de dépôt', $contenu, null, $c->getReference(), 'Référence de votre dépôt');

        return [$this->gabarit->rendre($html), $this->nom('decharge-' . $c->getReference())];
    }

    /** Cachet « Arrivée » à imprimer (étiquette) ou à reporter à la main sur le courrier papier : référence, date, heure, agent. */
    public function cachetArrivee(int $id, Utilisateur $acteur): array
    {
        $c = $this->courriers->getVisible($id, $this->courrierVisibilite->pour($acteur));
        $c->getSens() === SensCourrier::ARRIVEE || throw new DomainException('Le cachet « Arrivée » concerne un courrier arrivé.', 409);
        $e = G::e(...);
        $recu = $c->getCreatedAt();
        $cachet = '<div class="cachet"><div class="t">PROGRAMME NATIONAL DE SANTÉ MENTALE</div><div class="a">ARRIVÉE</div>'
            . '<div class="r">' . $e($c->getReference()) . '</div>'
            . '<div class="d">' . $recu->format('d/m/Y') . ' · ' . $recu->format('H:i') . '</div>'
            . '<div class="p">Pièces : ' . $c->getNombrePieces() . ' · ' . $e($c->getCreateur()->getNomComplet()) . '</div></div>';
        $style = '<style>@page{margin:20mm}body{font-family:DejaVu Sans}.cachet{width:78mm;border:2.5px solid #0b3d22;border-radius:6px;padding:8px 10px;text-align:center;color:#0b3d22}'
            . '.t{font-size:8px;font-weight:bold;letter-spacing:.5px}.a{font-size:22px;font-weight:bold;letter-spacing:4px;color:#f08c1e;border-top:1px solid #0b3d22;border-bottom:1px solid #0b3d22;margin:5px 0;padding:3px 0}'
            . '.r{font-size:13px;font-weight:bold}.d{font-size:12px;margin-top:3px}.p{font-size:8px;margin-top:4px;color:#444}.n{font-size:9px;color:#666;margin-top:14px}</style>';
        $html = '<html><head><meta charset="utf-8">' . $style . '</head><body>' . $cachet . '<p class="n">Imprimez sur étiquette adhésive ou découpez et collez sur le courrier papier. ' . $e($c->getObjet()) . '</p></body></html>';

        return [$this->gabarit->rendre($html), $this->nom('cachet-' . $c->getReference())];
    }

    public function ordreMission(int $id, Utilisateur $acteur): array
    {
        $m = $this->missions->getVisible($id, $this->missionVisibilite->pour($acteur));
        $m->getCodeVerification() !== null || throw new DomainException('L\'ordre de mission n\'est disponible qu\'une fois signé.', 409);
        $e = G::e(...);

        $lignes = '';
        foreach ($m->getMembres() as $membre) {
            $a = $membre->getAgent();
            $lignes .= sprintf('<tr><td>%s %s</td><td>%s</td><td>%s</td></tr>', $e($a->getPrenoms()), $e($a->getNom()), $e($a->getFonction()), $e($membre->getQualite()) . ($membre->isChef() && stripos($membre->getQualite(), 'chef') === false ? ' (chef de mission)' : ''));
        }
        $contenu = '<table class="cles">'
            . '<tr><td>Objet</td><td><b>' . $e($m->getObjet()) . '</b></td></tr>'
            . '<tr><td>Lieu</td><td>' . $e($m->getLieu()) . '</td></tr>'
            . '<tr><td>Période</td><td>du ' . $m->getDateDebut()->format('d/m/Y') . ' au ' . $m->getDateFin()->format('d/m/Y') . '</td></tr>'
            . '<tr><td>Pôle</td><td>' . $e($m->getUnite()->getNom()) . '</td></tr>'
            . ($m->getVehicule() ? '<tr><td>Véhicule</td><td>' . $e($m->getVehicule()) . '</td></tr>' : '')
            . ($m->getPilier() ? '<tr><td>Pilier stratégique</td><td>' . $e($this->piliers->libelle(CodeReferentiel::PILIER_STRATEGIQUE, $m->getPilier())) . '</td></tr>' : '')
            . ($m->getFinanceur() ? '<tr><td>Financement</td><td>' . $e($m->getFinanceur()) . '</td></tr>' : '')
            . '</table><p>Les agents ci-dessous sont autorisés à se rendre en mission :</p>'
            . '<table class="lignes"><tr><th>Agent</th><th>Fonction</th><th>Qualité</th></tr>' . $lignes . '</table>'
            . ($m->getRapportEcheance() ? '<p>Rapport de mission à remettre avant le <b>' . $m->getRapportEcheance()->format('d/m/Y') . '</b>.</p>' : '');

        return [$this->gabarit->rendre($this->gabarit->document($m->getReference(), 'Ordre de mission', $contenu, $this->signature($m->getSigneAt(), $m->getSignePar(), $m->getCodeVerification()))), $this->nom($m->getReference())];
    }

    public function noteService(int $id, Utilisateur $acteur): array
    {
        $n = $this->notes->visible($id, $acteur);
        $contenu = ($n->getSigneAt() === null ? '<div class="projet">PROJET — non signé</div>' : '') . '<div>' . G::paragraphes($n->getCorps()) . '</div>';

        return [$this->gabarit->rendre($this->gabarit->document($n->getReference(), 'Note de service', '<p><b>Objet : ' . G::e($n->getTitre()) . '</b></p>' . $contenu, $this->signature($n->getSigneAt(), $n->getSignePar(), $n->getCodeVerification()))), $this->nom($n->getReference())];
    }

    /** Attestation de stage ou de travail : « PROJET » tant qu'elle n'est pas signée, puis QR de vérification. */
    public function attestation(int $id, Utilisateur $acteur): array
    {
        $a = $this->attestations->visible($id, $acteur);
        $e = G::e(...);
        if ($a->getStage() !== null) {
            $s = $a->getStage();
            $contenu = '<p>Le Directeur Coordonnateur du Programme National de Santé Mentale atteste que :</p>'
                . '<p style="text-align:center;font-size:14px"><b>' . $e($s->getPrenoms() . ' ' . mb_strtoupper($s->getNom())) . '</b></p>'
                . '<p>étudiant(e) à <b>' . $e($s->getEcole()) . '</b>, a effectué un stage au sein de l\'unité <b>' . $e($s->getUnite()->getNom()) . '</b>, '
                . 'du <b>' . $s->getDebut()->format('d/m/Y') . '</b> au <b>' . $s->getFin()->format('d/m/Y') . '</b>, sur le thème :</p>'
                . '<p style="text-align:center"><i>« ' . $e($s->getTheme()) . ' »</i></p>'
                . '<p>sous l\'encadrement de ' . $e($s->getEncadrant()->getPrenoms() . ' ' . $s->getEncadrant()->getNom()) . '.</p>';
            $titre = 'Attestation de stage';
        } else {
            $g = $a->getAgent();
            $contenu = '<p>Le Directeur Coordonnateur du Programme National de Santé Mentale atteste que :</p>'
                . '<p style="text-align:center;font-size:14px"><b>' . $e($g->getPrenoms() . ' ' . mb_strtoupper($g->getNom())) . '</b></p>'
                . '<p>exerce au sein du Programme, en qualité de <b>' . $e($g->getFonction()) . '</b>, à l\'unité <b>' . $e($g->getUnite()->getNom()) . '</b>.</p>';
            $titre = 'Attestation de travail';
        }
        $contenu = ($a->getSigneAt() === null ? '<div class="projet">PROJET — non signé</div>' : '') . $contenu
            . '<p>La présente attestation est délivrée à l\'intéressé(e) pour servir et valoir ce que de droit.</p>';

        return [$this->gabarit->rendre($this->gabarit->document($a->getReference(), $titre, $contenu, $this->signature($a->getSigneAt(), $a->getSignePar(), $a->getCodeVerification()))), $this->nom($a->getReference())];
    }

    public function bonCommande(int $id, Utilisateur $acteur): array
    {
        $b = $this->bons->visible($id, $acteur);
        $e = G::e(...);
        $fcfa = static fn (int $n): string => number_format($n, 0, ',', ' ') . ' FCFA';
        $lignes = '';
        foreach ($b->getLignes() as $i => $l) {
            $lignes .= sprintf('<tr><td>%d</td><td>%s</td><td style="text-align:right">%d</td><td style="text-align:right">%s</td><td style="text-align:right">%s</td></tr>', $i + 1, $e($l['designation']), $l['quantite'], $fcfa($l['prixUnitaire']), $fcfa($l['quantite'] * $l['prixUnitaire']));
        }
        $contenu = ($b->getSigneAt() === null ? '<div class="projet">PROJET — non signé</div>' : '')
            . '<table class="cles"><tr><td>Fournisseur</td><td><b>' . $e($b->getFournisseur()) . '</b></td></tr><tr><td>Objet</td><td>' . $e($b->getObjet()) . '</td></tr>'
            . '<tr><td>Pôle demandeur</td><td>' . $e($b->getUnite()->getNom()) . '</td></tr>'
            . ($b->getImputation() ? '<tr><td>Imputation</td><td>' . $e($b->getImputation()) . '</td></tr>' : '')
            . ($b->getLivraisonAt() ? '<tr><td>Livraison souhaitée</td><td>' . $b->getLivraisonAt()->format('d/m/Y') . '</td></tr>' : '') . '</table><br>'
            . '<table class="lignes"><tr><th>N°</th><th>Désignation</th><th>Qté</th><th>Prix unitaire</th><th>Montant</th></tr>' . $lignes
            . '<tr><td colspan="4" style="text-align:right"><b>Total</b></td><td style="text-align:right"><b>' . $fcfa($b->getMontant()) . '</b></td></tr></table>';

        return [$this->gabarit->rendre($this->gabarit->document($b->getReference(), 'Bon de commande', $contenu, $this->signature($b->getSigneAt(), $b->getSignePar(), $b->getCodeVerification()))), $this->nom($b->getReference())];
    }

    /** Liste de présence à imprimer : participants attendus, cases à signer, QR menant à l'émargement numérique. */
    public function listePresence(int $id, Utilisateur $acteur): array
    {
        $r = $this->reunions->getVisible($id, $this->reunionVisibilite->pour($acteur));
        $e = G::e(...);

        $lignes = '';
        $n = 0;
        foreach ($r->getParticipants() as $p) {
            $a = $p->getAgent();
            $lignes .= sprintf('<tr><td>%d</td><td>%s %s</td><td>%s</td><td style="width:120px"></td></tr>', ++$n, $e($a->getPrenoms()), $e($a->getNom()), $e($a->getFonction()));
        }
        for ($i = 0; $i < 5; ++$i) {
            $lignes .= sprintf('<tr><td>%d</td><td style="height:22px"></td><td></td><td></td></tr>', ++$n);
        }
        $contenu = '<table class="cles"><tr><td>Réunion</td><td><b>' . $e($r->getTitre()) . '</b></td></tr>'
            . '<tr><td>Date</td><td>' . $r->getDebutAt()->format('d/m/Y à H:i') . '</td></tr><tr><td>Lieu</td><td>' . $e($r->getLieu()) . '</td></tr>' . ($r->getPilier() ? '<tr><td>Pilier stratégique</td><td>' . $e($this->piliers->libelle(CodeReferentiel::PILIER_STRATEGIQUE, $r->getPilier())) . '</td></tr>' : '') . '</table>'
            . '<table class="lignes"><tr><th>N°</th><th>Nom et prénoms</th><th>Fonction / structure</th><th>Signature</th></tr>' . $lignes . '</table>';
        $html = $this->gabarit->document($r->getReference(), 'Liste de présence', $contenu, null, $this->gabarit->urlPublique('/presence/' . $r->getCodePresence()), 'Scannez pour signer votre présence en ligne');

        return [$this->gabarit->rendre($html), $this->nom('presence-' . $r->getReference())];
    }

    /**
     * @return array{signataire: string, date: string, code: string}|null
     */
    private function signature(?\DateTimeImmutable $date, ?Utilisateur $signataire, ?string $code): ?array
    {
        return $date === null || $signataire === null || $code === null ? null : ['signataire' => $signataire->getNomComplet(), 'date' => $date->format('d/m/Y'), 'code' => $code];
    }

    private function nom(string $reference): string
    {
        return preg_replace('/[^A-Za-z0-9_-]+/', '-', $reference) . '.pdf';
    }
}
