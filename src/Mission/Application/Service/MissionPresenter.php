<?php

namespace App\Mission\Application\Service;

use App\Circuit\Domain\Repository\EtapeCircuitRepositoryInterface;
use App\Mission\Application\DTO\MissionDetailResponse;
use App\Mission\Application\DTO\MissionResponse;
use App\Mission\Domain\Entity\Mission;
use App\Mission\Domain\Entity\MissionMembre;
use App\Mission\Domain\Entity\MissionPiece;
use App\Mission\Domain\Enum\CategoriePiece;
use App\Mission\Domain\Enum\StatutMission;
use App\Parametrage\Application\Service\EcheanceService;
use App\Parametrage\Application\Service\ParametreCle;
use App\Parametrage\Application\Service\ParametreService;
use App\Parametrage\Application\Service\ReferentielService;
use App\Parametrage\Domain\Enum\CodeReferentiel;
use App\Security\Application\Service\DelegationService;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\RoleCode;

class MissionPresenter
{
    public function __construct(
        private readonly MissionActionService $actions,
        private readonly EcheanceService $echeances,
        private readonly ParametreService $parametres,
        private readonly DelegationService $delegations,
        private readonly EtapeCircuitRepositoryInterface $historique,
        private readonly ReferentielService $referentiels,
    ) {
    }

    public function detail(Mission $m, Utilisateur $acteur): MissionDetailResponse
    {
        $depose = $m->getRapportDeposeAt() !== null;

        return new MissionDetailResponse(
            MissionResponse::from($m),
            [
                'objet' => $m->getObjet(), 'organisateur' => $m->getOrganisateur(), 'financeur' => $m->getFinanceur(),
                'vehicule' => $m->getVehicule(), 'budgetFcfa' => $m->getBudget(), 'demandeur' => $m->getCreateur()->getNomComplet(),
                'motifFin' => $m->getMotifFin(), 'pilier' => $m->getPilier(), 'pilierLibelle' => $this->referentiels->libelle(CodeReferentiel::PILIER_STRATEGIQUE, $m->getPilier()),
            ],
            array_values($m->getMembres()->map(static fn (MissionMembre $e) => [
                'agentId' => $e->getAgent()->getId(), 'nom' => $e->getAgent()->getPrenoms() . ' ' . $e->getAgent()->getNom(),
                'qualite' => $e->getQualite(), 'chef' => $e->isChef(), 'photo' => $e->getAgent()->getCompte()?->getPhoto()?->toRfc4122(),
            ])->toArray()),
            $m->getStatut()->ordreSigne() ? [
                'reference' => $m->getReference(), 'signePar' => $m->getSignePar()?->getNomComplet(),
                'signeLe' => $m->getSigneAt()?->format(\DATE_ATOM), 'codeVerification' => $m->getCodeVerification(),
            ] : null,
            [
                'echeance' => $m->getRapportEcheance()?->format('Y-m-d'), 'depose' => $depose,
                'deposeLe' => $m->getRapportDeposeAt()?->format(\DATE_ATOM), 'corps' => $m->getRapportCorps(),
                'peutDeposer' => $m->getStatut() === StatutMission::TERMINEE && !$depose && $this->actions->estChef($m, $acteur),
            ],
            $m->getStatut() === StatutMission::TERMINEE && !$depose
                ? $this->echeances->evaluer($m->getRapportEcheance(), $this->parametres->getInt(ParametreCle::DELAI_RAPPORT_MISSION), false) : null,
            $this->pieces($m, $acteur),
            array_map(static fn ($e) => [
                'de' => $e->getDe(), 'vers' => $e->getVers(), 'action' => $e->getAction(),
                'acteur' => $e->getActeur()?->getNomComplet() ?? 'Système', 'parDelegationDe' => $e->getParDelegationDe()?->getNomComplet(),
                'commentaire' => $e->getCommentaire(), 'le' => $e->getSurvenuAt()->format(\DATE_ATOM),
            ], $this->historique->findBySujet($m->codeCircuit(), (int) $m->getId())),
            $this->actions->disponibles($m, $acteur),
        );
    }

    /**
     * Les justificatifs ne sont montrés qu'à la DAF, à la Direction et au contrôle.
     *
     * @return list<array<string, mixed>>
     */
    private function pieces(Mission $m, Utilisateur $acteur): array
    {
        $voitJustificatifs = $this->delegations->aUnDesRoles($acteur, [RoleCode::DAF, RoleCode::DIRECTEUR, RoleCode::ADJOINT, RoleCode::CONTROLEUR]);

        return array_values(array_map(static fn (MissionPiece $p) => [
            'id' => $p->getId(), 'categorie' => $p->getCategorie()->value, 'legende' => $p->getLegende(),
            'nom' => $p->getFichier()->getNomOriginal(), 'taille' => $p->getFichier()->getTaille(),
        ], array_filter($m->getPieces()->toArray(), static fn (MissionPiece $p) => $p->getCategorie() !== CategoriePiece::JUSTIFICATIF || $voitJustificatifs)));
    }
}
