<?php

namespace App\Rapport\Application\Service;

use App\Circuit\Domain\Repository\EtapeCircuitRepositoryInterface;
use App\Parametrage\Application\Service\CalendrierService;
use App\Parametrage\Application\Service\EcheanceService;
use App\Parametrage\Application\Service\EtatEcheance;
use App\Parametrage\Application\Service\ReferentielService;
use App\Parametrage\Domain\Enum\CodeReferentiel;
use App\Rapport\Application\DTO\RapportResponse;
use App\Rapport\Domain\Entity\Rapport;
use App\Rapport\Domain\Entity\RapportVersion;
use App\Security\Domain\Entity\Utilisateur;

class RapportPresenter
{
    public function __construct(
        private readonly RapportActionService $actions,
        private readonly EcheanceService $echeances,
        private readonly CalendrierService $calendrier,
        private readonly ReferentielService $referentiels,
        private readonly EtapeCircuitRepositoryInterface $historique,
    ) {
    }

    public function ligne(Rapport $r): RapportResponse
    {
        return RapportResponse::from($r, $this->referentiels->libelle(CodeReferentiel::TYPE_RAPPORT, $r->getType()), $this->etat($r));
    }

    /** Couleur de l'échéance de dépôt ; grise dès que le rapport est remis. */
    public function etat(Rapport $r): EtatEcheance
    {
        $delai = $r->getEcheance() !== null ? max(1, $this->calendrier->joursOuvresEntre($r->getCreatedAt()?->setTime(0, 0) ?? new \DateTimeImmutable('today'), $r->getEcheance())) : null;

        return $this->echeances->evaluer($r->getEcheance(), $delai, $r->getStatut()->estRendu());
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(Rapport $r, Utilisateur $acteur): array
    {
        return [
            'rapport' => $this->ligne($r),
            'circuit' => $r->getCircuit(),
            'pilier' => $r->getPilier(), 'pilierLibelle' => $this->referentiels->libelle(CodeReferentiel::PILIER_STRATEGIQUE, $r->getPilier()),
            'financement' => $r->getFinancement(),
            'rubriques' => array_map(static fn (array $rub) => $rub + ['texte' => $r->getContenu()[$rub['code']] ?? ''], $r->getRubriques()),
            'motifRetour' => $r->getMotifRetour(),
            'sources' => array_values($r->getSources()->map(fn (Rapport $s) => [
                'id' => $s->getId(), 'reference' => $s->getReference(), 'titre' => $s->getTitre(), 'pole' => $s->getUnite()->getNom(), 'contenu' => $s->getContenu(),
            ])->toArray()),
            'versions' => array_values($r->getVersions()->map(static fn (RapportVersion $v) => [
                'numero' => $v->getNumero(), 'action' => $v->getAction(), 'auteur' => $v->getAuteur()->getNomComplet(), 'le' => $v->getCreeAt()->format(\DATE_ATOM),
            ])->toArray()),
            'historique' => array_map(static fn ($e) => [
                'de' => $e->getDe(), 'vers' => $e->getVers(), 'action' => $e->getAction(),
                'acteur' => $e->getActeur()?->getNomComplet() ?? 'Système', 'parDelegationDe' => $e->getParDelegationDe()?->getNomComplet(),
                'commentaire' => $e->getCommentaire(), 'le' => $e->getSurvenuAt()->format(\DATE_ATOM),
            ], $this->historique->findBySujet($r->codeCircuit(), (int) $r->getId())),
            'peutModifier' => $this->actions->peutModifier($r, $acteur),
            'actions' => $this->actions->disponibles($r, $acteur),
        ];
    }
}
