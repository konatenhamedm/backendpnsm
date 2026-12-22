<?php

namespace App\Courrier\Application\Service;

use App\Circuit\Domain\Repository\EtapeCircuitRepositoryInterface;
use App\Courrier\Application\DTO\CourrierDetailResponse;
use App\Courrier\Application\DTO\CourrierResponse;
use App\Courrier\Domain\Entity\Courrier;
use App\Courrier\Domain\Entity\Imputation;
use App\Parametrage\Application\Service\EcheanceService;
use App\Security\Domain\Entity\Utilisateur;

/**
 * Construit les réponses de l'API à partir d'un courrier (couleur d'échéance, historique, boutons).
 */
class CourrierPresenter
{
    public function __construct(
        private readonly EcheanceService $echeances,
        private readonly CourrierActionService $actions,
        private readonly EtapeCircuitRepositoryInterface $historique,
    ) {
    }

    public function resume(Courrier $c): CourrierResponse
    {
        return CourrierResponse::from($c, $this->echeances->evaluer($c->getEcheance(), $c->getDelaiJours(), $c->getStatut()->estTermine()));
    }

    public function detail(Courrier $c, Utilisateur $acteur): CourrierDetailResponse
    {
        $scan = $c->getScan();

        return new CourrierDetailResponse(
            $this->resume($c),
            $c->getReferenceExterne(),
            $c->getDateOrigine()?->format('Y-m-d'),
            $c->getDestinataires(),
            $c->getNombrePieces(),
            $c->getCorps(),
            $c->getCourrierOrigine()?->getReference(),
            $c->getMotifFin(),
            $scan ? ['id' => (string) $scan->getUuid(), 'nom' => $scan->getNomOriginal(), 'mime' => $scan->getMime(), 'taille' => $scan->getTaille()] : null,
            $c->getSignePar() ? ['par' => $c->getSignePar()->getNomComplet(), 'le' => (string) $c->getSigneAt()?->format(\DATE_ATOM), 'code' => (string) $c->getCodeVerification()] : null,
            array_values($c->getImputations()->map(static fn (Imputation $i) => [
                'destinataire' => $i->libelleDestinataire(),
                'type' => $i->getAgent() ? 'AGENT' : 'POLE',
                'photo' => $i->getAgent()?->getCompte()?->getPhoto()?->toRfc4122(),
                'pilote' => $i->isPilote(),
                'mentions' => array_map(static fn ($m) => $m->value, $i->getMentions()),
                'instructions' => $i->getInstructions(),
                'imputePar' => $i->getImputePar()->getNomComplet(),
                'parDelegationDuDirecteur' => $i->isParDelegationDuDirecteur(),
                'accuseReceptionLe' => $i->getAccuseReceptionAt()?->format(\DATE_ATOM),
            ])->toArray()),
            array_map(static fn ($e) => [
                'de' => $e->getDe(),
                'vers' => $e->getVers(),
                'action' => $e->getAction(),
                'acteur' => $e->getActeur()?->getNomComplet() ?? 'Système',
                'parDelegationDe' => $e->getParDelegationDe()?->getNomComplet(),
                'commentaire' => $e->getCommentaire(),
                'le' => $e->getSurvenuAt()->format(\DATE_ATOM),
            ], $this->historique->findBySujet($c->codeCircuit(), (int) $c->getId())),
            $this->actions->disponibles($c, $acteur),
            $this->actions->peutRedigerLaReponse($c, $acteur),
        );
    }
}
