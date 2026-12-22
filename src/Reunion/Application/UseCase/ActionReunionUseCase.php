<?php

namespace App\Reunion\Application\UseCase;

use App\Organisation\Domain\Repository\AgentRepositoryInterface;
use App\Reunion\Application\DTO\AvancerDecisionRequest;
use App\Reunion\Application\DTO\CompteRenduRequest;
use App\Reunion\Application\DTO\DecisionRequest;
use App\Reunion\Application\Service\ReunionActionService;
use App\Reunion\Application\Service\ReunionNotifier;
use App\Reunion\Application\Service\ReunionPresenter;
use App\Reunion\Application\Service\ReunionVisibiliteService;
use App\Reunion\Domain\Entity\Decision;
use App\Reunion\Domain\Entity\Reunion;
use App\Reunion\Domain\Enum\StatutReunion;
use App\Reunion\Domain\Repository\ReunionRepositoryInterface;
use App\Security\Application\Service\AuditLogger;
use App\Security\Application\Service\DelegationService;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\RoleCode;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\ForbiddenException;

/**
 * Étapes d'une réunion (convoquer, ouvrir, compte rendu, clôture…) et suivi de ses décisions.
 */
class ActionReunionUseCase
{
    public function __construct(
        private readonly ReunionRepositoryInterface $reunions,
        private readonly AgentRepositoryInterface $agents,
        private readonly ReunionVisibiliteService $visibilite,
        private readonly ReunionActionService $actions,
        private readonly ReunionNotifier $notifier,
        private readonly DelegationService $delegations,
        private readonly ReunionPresenter $presenter,
        private readonly AuditLogger $audit,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function execute(int $id, string $action, Utilisateur $acteur, ?string $motif, string $portee = 'SEULE'): array
    {
        $reunion = $this->charger($id, $acteur);
        $serie = $action === 'annuler' && $portee === 'SUIVANTES';
        !$serie || $reunion->getSerie() !== null || throw new DomainException('Cette réunion ne fait pas partie d\'une série.', 422);
        $this->actions->executer($reunion, $action, $acteur, $motif);
        $serie && $this->annulerSuivantes($reunion, $acteur, $motif);

        return $this->enregistrer($reunion, 'reunion.' . $action, $acteur);
    }

    /**
     * @return array<string, mixed>
     */
    public function deposerCompteRendu(int $id, CompteRenduRequest $d, Utilisateur $acteur): array
    {
        $reunion = $this->charger($id, $acteur);
        $this->actions->autoriser($reunion, 'deposer_cr', $acteur);
        $reunion->getStatut() === StatutReunion::EN_COURS || throw new DomainException('Le compte rendu se dépose pendant ou après la séance ouverte.', 409);

        $reunion->rediger($d->corps, new \DateTimeImmutable());
        $this->actions->executer($reunion, 'deposer_cr', $acteur);

        return $this->enregistrer($reunion, 'reunion.deposer_cr', $acteur);
    }

    /**
     * @return array<string, mixed>
     */
    public function ajouterDecision(int $id, DecisionRequest $d, Utilisateur $acteur): array
    {
        $reunion = $this->charger($id, $acteur);
        $this->actions->estOrganisateur($reunion, $acteur) || throw new ForbiddenException('Seul l\'organisateur enregistre les décisions.');
        $reunion->getStatut()->accepteDecisions() || throw new DomainException('Les décisions s\'enregistrent pendant la séance, avant la clôture.', 409);
        $d->echeance >= new \DateTimeImmutable('today') || throw new DomainException('L\'échéance ne peut pas être dans le passé.', 422);

        $decision = new Decision($reunion, $d->libelle, $this->agents->getById((int) $d->responsableId), $d->echeance->setTime(0, 0));
        $reunion->ajouterDecision($decision);
        $this->notifier->decisionAssignee($decision, $acteur);

        return $this->enregistrer($reunion, 'reunion.decision_ajoutee', $acteur);
    }

    /**
     * @return array<string, mixed>
     */
    public function avancerDecision(int $id, int $decisionId, AvancerDecisionRequest $d, Utilisateur $acteur): array
    {
        $reunion = $this->charger($id, $acteur);
        $decision = $this->reunions->getDecision($id, $decisionId);
        $responsable = $decision->getResponsable()->getCompte() === $acteur;
        if (!$responsable && !$this->actions->estOrganisateur($reunion, $acteur) && !$this->delegations->aUnDesRoles($acteur, [RoleCode::DIRECTEUR])) {
            throw new ForbiddenException('Seuls le responsable, l\'organisateur et le Directeur font avancer une décision.');
        }

        $decision->avancer($d->statut, new \DateTimeImmutable());

        return $this->enregistrer($reunion, 'reunion.decision_avancee', $acteur);
    }

    /** Annule aussi les occurrences suivantes de la série qui ne sont pas encore ouvertes (même organisateur). */
    private function annulerSuivantes(Reunion $reunion, Utilisateur $acteur, ?string $motif): void
    {
        foreach ($this->reunions->findBySerie($reunion->getSerie()) as $suivante) {
            if ($suivante === $reunion || $suivante->getSerieRang() <= $reunion->getSerieRang() || !\in_array($suivante->getStatut(), [StatutReunion::PLANIFIEE, StatutReunion::CONVOQUEE], true)) {
                continue;
            }
            $this->actions->executer($suivante, 'annuler', $acteur, $motif);
            $this->enregistrer($suivante, 'reunion.annuler', $acteur);
        }
    }

    private function charger(int $id, Utilisateur $acteur): Reunion
    {
        return $this->reunions->getVisible($id, $this->visibilite->pour($acteur));
    }

    /**
     * @return array<string, mixed>
     */
    private function enregistrer(Reunion $reunion, string $action, Utilisateur $acteur): array
    {
        $this->reunions->save($reunion);
        $this->audit->log($action, 'Reunion', $reunion->getId(), ['reference' => $reunion->getReference(), 'statut' => $reunion->getEtape()]);

        return $this->presenter->detail($reunion, $acteur);
    }
}
