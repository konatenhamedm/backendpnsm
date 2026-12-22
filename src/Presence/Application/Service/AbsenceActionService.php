<?php

namespace App\Presence\Application\Service;

use App\Circuit\Application\Service\CircuitEngine;
use App\Organisation\Application\Service\PerimetreService;
use App\Presence\Domain\Entity\Absence;
use App\Presence\Domain\Enum\StatutAbsence;
use App\Presence\Domain\Enum\TypeAbsence;
use App\Security\Application\Service\DelegationService;
use App\Security\Application\Service\PermissionChecker;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction as P;
use App\Security\Domain\Enum\RoleCode;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\ForbiddenException;

/**
 * Règles d'une demande précise, en plus de la matrice et du circuit : avis du pôle de l'agent,
 * solde de congés à la vérification, annulation par le demandeur.
 */
class AbsenceActionService
{
    private const ROLES_CONSULTATION = [RoleCode::DIRECTEUR, RoleCode::ADJOINT, RoleCode::RH, RoleCode::SECR_CENTRAL];

    public function __construct(
        private readonly CircuitEngine $engine,
        private readonly PermissionChecker $permissions,
        private readonly PerimetreService $perimetre,
        private readonly DelegationService $delegations,
        private readonly SoldeCongesService $solde,
    ) {
    }

    public function executer(Absence $absence, string $action, Utilisateur $acteur, ?string $motif = null): void
    {
        $this->autoriser($absence, $action, $acteur);
        if ($action === 'verifier') {
            $this->verifierSolde($absence);
        }

        $this->engine->appliquer($absence, $action, $acteur, $motif);

        if (\in_array($action, ['refuser', 'annuler'], true)) {
            $absence->noterMotif($motif);
        }
    }

    public function autoriser(Absence $absence, string $action, Utilisateur $acteur): void
    {
        if (!\in_array($action, ['avis', 'verifier', 'accorder', 'refuser', 'annuler'], true)) {
            throw new ForbiddenException('Cette étape est automatique.');
        }
        if ($action === 'annuler') {
            $absence->getCreateur() === $acteur || throw new ForbiddenException('Seul le demandeur annule sa demande.');

            return;
        }
        $this->permissions->peut($acteur, ModuleCode::PRESENCES, P::VALIDER) || throw new ForbiddenException();

        if ($action === 'avis' && !$this->delegations->aUnDesRoles($acteur, [RoleCode::ADJOINT, RoleCode::DIRECTEUR])
            && !$this->perimetre->portee($acteur)->couvreUnite($absence->getAgent()->getUnite()->getId())) {
            throw new ForbiddenException('Seul le responsable du pôle de l\'agent donne son avis.');
        }
    }

    /** Le justificatif est médical : réservé à l'agent, à son pôle et aux fonctions de décision. */
    public function peutVoirJustificatif(Absence $absence, Utilisateur $acteur): bool
    {
        return $absence->getCreateur() === $acteur
            || $this->delegations->aUnDesRoles($acteur, self::ROLES_CONSULTATION)
            || $this->perimetre->portee($acteur)->couvreUnite($absence->getAgent()->getUnite()->getId());
    }

    /**
     * @return list<string>
     */
    public function disponibles(Absence $absence, Utilisateur $acteur): array
    {
        $actions = [];
        foreach ($this->engine->transitionsPossibles($absence, $acteur) as $transition) {
            try {
                $this->autoriser($absence, $transition->action, $acteur);
                $actions[] = $transition->action;
            } catch (ForbiddenException) {
            }
        }

        return array_values(array_unique($actions));
    }

    private function verifierSolde(Absence $absence): void
    {
        if ($absence->getType() !== TypeAbsence::CONGE || $absence->getStatut() !== StatutAbsence::AVIS_DONNE) {
            return;
        }
        $solde = $this->solde->pour($absence->getAgent(), (int) $absence->getDateDebut()->format('Y'));
        if ($absence->getNbJours() > $solde['restant']) {
            throw new DomainException(sprintf('Solde de congés insuffisant : %d jour(s) restant pour %d demandé(s).', $solde['restant'], $absence->getNbJours()), 409);
        }
    }
}
