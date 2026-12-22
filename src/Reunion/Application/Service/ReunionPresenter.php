<?php

namespace App\Reunion\Application\Service;

use App\Circuit\Domain\Repository\EtapeCircuitRepositoryInterface;
use App\Parametrage\Application\Service\ReferentielService;
use App\Parametrage\Domain\Enum\CodeReferentiel;
use App\Reunion\Application\DTO\ReunionResponse;
use App\Reunion\Domain\Repository\ReunionRepositoryInterface;
use App\Reunion\Domain\Entity\Decision;
use App\Reunion\Domain\Entity\Emargement;
use App\Reunion\Domain\Entity\Reunion;
use App\Reunion\Domain\Entity\ReunionParticipant;
use App\Security\Domain\Entity\Utilisateur;

class ReunionPresenter
{
    public function __construct(
        private readonly ReunionActionService $actions,
        private readonly EtapeCircuitRepositoryInterface $historique,
        private readonly ReferentielService $referentiels,
        private readonly ReunionRepositoryInterface $reunions,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(Reunion $r, Utilisateur $acteur): array
    {
        $maintenant = new \DateTimeImmutable();

        return [
            'reunion' => ReunionResponse::from($r, $this->referentiels->libelle(CodeReferentiel::TYPE_REUNION, $r->getType())),
            'ordreDuJour' => $r->getOrdreDuJour(),
            'serie' => $this->serie($r),
            'pilier' => $r->getPilier(), 'pilierLibelle' => $this->referentiels->libelle(CodeReferentiel::PILIER_STRATEGIQUE, $r->getPilier()),
            'organisateur' => $r->getOrganisateur()->getNomComplet(), 'organisateurPhoto' => $r->getOrganisateur()->getPhoto()?->toRfc4122(),
            'motifFin' => $r->getMotifFin(),
            'participants' => array_values($r->getParticipants()->map(static fn (ReunionParticipant $p) => [
                'agentId' => $p->getAgent()->getId(), 'nom' => $p->getAgent()->getPrenoms() . ' ' . $p->getAgent()->getNom(), 'present' => $r->aEmargeAgent($p->getAgent()), 'photo' => $p->getAgent()->getCompte()?->getPhoto()?->toRfc4122(),
            ])->toArray()),
            'presence' => array_values($r->getEmargements()->map(static fn (Emargement $e) => [
                'nom' => $e->getNom(), 'structure' => $e->getStructure(), 'fonction' => $e->getFonction(), 'contact' => $e->getContact(),
                'agentId' => $e->getAgent()?->getId(), 'signeLe' => $e->getSigneAt()->format(\DATE_ATOM),
            ])->toArray()),
            'compteRendu' => ['corps' => $r->getCompteRendu(), 'deposeLe' => $r->getCrDeposeAt()?->format(\DATE_ATOM)],
            'decisions' => array_values($r->getDecisions()->map(static fn (Decision $d) => self::decision($d, $maintenant))->toArray()),
            'historique' => array_map(static fn ($e) => [
                'de' => $e->getDe(), 'vers' => $e->getVers(), 'action' => $e->getAction(),
                'acteur' => $e->getActeur()?->getNomComplet() ?? 'Système', 'parDelegationDe' => $e->getParDelegationDe()?->getNomComplet(),
                'commentaire' => $e->getCommentaire(), 'le' => $e->getSurvenuAt()->format(\DATE_ATOM),
            ], $this->historique->findBySujet($r->codeCircuit(), (int) $r->getId())),
            'peutAfficherQr' => $this->actions->peutAfficherQr($r, $acteur),
            'actions' => $this->actions->disponibles($r, $acteur),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function decision(Decision $d, \DateTimeImmutable $maintenant): array
    {
        return [
            'id' => $d->getId(), 'reunionId' => $d->getReunion()->getId(), 'reunion' => $d->getReunion()->getReference(), 'libelle' => $d->getLibelle(),
            'responsableId' => $d->getResponsable()->getId(), 'responsable' => $d->getResponsable()->getPrenoms() . ' ' . $d->getResponsable()->getNom(),
            'echeance' => $d->getEcheance()->format('Y-m-d'), 'statut' => $d->getStatut()->value,
            'enRetard' => $d->estEnRetard($maintenant), 'realiseeLe' => $d->getRealiseeAt()?->format(\DATE_ATOM),
        ];
    }

    /**
     * Réunion récurrente : rang de celle-ci et dates de toutes les occurrences.
     *
     * @return array<string, mixed>|null
     */
    private function serie(Reunion $r): ?array
    {
        if ($r->getSerie() === null) {
            return null;
        }
        $toutes = $this->reunions->findBySerie($r->getSerie());

        return ['rang' => $r->getSerieRang(), 'total' => \count($toutes), 'occurrences' => array_map(static fn (Reunion $o) => [
            'id' => $o->getId(), 'rang' => $o->getSerieRang(), 'debutAt' => $o->getDebutAt()->format(\DATE_ATOM), 'statut' => $o->getStatut()->value,
        ], $toutes)];
    }
}
