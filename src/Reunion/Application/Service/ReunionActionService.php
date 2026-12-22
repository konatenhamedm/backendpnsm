<?php

namespace App\Reunion\Application\Service;

use App\Circuit\Application\Service\CircuitEngine;
use App\Reunion\Domain\Entity\Reunion;
use App\Reunion\Domain\Enum\StatutReunion;
use App\Security\Application\Service\DelegationService;
use App\Security\Application\Service\PermissionChecker;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction as P;
use App\Security\Domain\Enum\RoleCode;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\ForbiddenException;

/**
 * Règles d'une réunion précise, en plus de la matrice et du circuit : l'organisateur conduit les étapes,
 * la Direction valide le compte rendu.
 */
class ReunionActionService
{
    private const ORGANISATEUR = ['convoquer', 'ouvrir', 'deposer_cr', 'cloturer', 'annuler'];
    private const ROLES_QR = [RoleCode::DIRECTEUR, RoleCode::ADJOINT, RoleCode::SECR_CENTRAL, RoleCode::ADMIN];

    public function __construct(
        private readonly CircuitEngine $engine,
        private readonly PermissionChecker $permissions,
        private readonly DelegationService $delegations,
    ) {
    }

    public function executer(Reunion $reunion, string $action, Utilisateur $acteur, ?string $motif = null): void
    {
        $this->autoriser($reunion, $action, $acteur);
        if ($action === 'convoquer' && $reunion->getParticipants()->isEmpty()) {
            throw new DomainException('Convoquez au moins un participant avant d\'envoyer la convocation.', 422);
        }

        $this->engine->appliquer($reunion, $action, $acteur, $motif);

        if ($action === 'annuler') {
            $reunion->noterMotif($motif);
        }
    }

    public function autoriser(Reunion $reunion, string $action, Utilisateur $acteur): void
    {
        if (\in_array($action, self::ORGANISATEUR, true)) {
            $reunion->getOrganisateur() === $acteur || throw new ForbiddenException('Seul l\'organisateur conduit cette étape.');
        } elseif (\in_array($action, ['valider_cr', 'renvoyer_cr'], true)) {
            $this->permissions->peut($acteur, ModuleCode::REUNIONS, P::VALIDER) || throw new ForbiddenException();
        } else {
            throw new ForbiddenException('Action inconnue.');
        }
    }

    public function estOrganisateur(Reunion $reunion, Utilisateur $acteur): bool
    {
        return $reunion->getOrganisateur() === $acteur;
    }

    /** QR de présence : à l'organisateur et aux fonctions de décision, tant que la réunion n'est pas annulée. */
    /** Modifiable tant qu'elle n'est pas ouverte : par l'organisateur ou la Direction. */
    public function peutModifier(Reunion $reunion, Utilisateur $acteur): bool
    {
        return \in_array($reunion->getStatut(), [StatutReunion::PLANIFIEE, StatutReunion::CONVOQUEE], true)
            && ($this->estOrganisateur($reunion, $acteur) || $this->delegations->aUnDesRoles($acteur, self::ROLES_QR));
    }

    public function peutAfficherQr(Reunion $reunion, Utilisateur $acteur): bool
    {
        return $reunion->getStatut() !== StatutReunion::ANNULEE
            && ($this->estOrganisateur($reunion, $acteur) || $this->delegations->aUnDesRoles($acteur, self::ROLES_QR));
    }

    /**
     * @return list<string>
     */
    public function disponibles(Reunion $reunion, Utilisateur $acteur): array
    {
        $actions = [];
        foreach ($this->engine->transitionsPossibles($reunion, $acteur) as $transition) {
            try {
                $this->autoriser($reunion, $transition->action, $acteur);
                $actions[] = $transition->action;
            } catch (ForbiddenException) {
            }
        }

        return array_values(array_unique($actions));
    }
}
