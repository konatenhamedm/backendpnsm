<?php

namespace App\Mission\Application\Service;

use App\Circuit\Application\Service\CircuitEngine;
use App\Mission\Domain\Entity\Mission;
use App\Mission\Domain\Enum\StatutMission;
use App\Organisation\Application\Service\PerimetreService;
use App\Parametrage\Application\Service\CalendrierService;
use App\Parametrage\Application\Service\ParametreCle;
use App\Parametrage\Application\Service\ParametreService;
use App\Security\Application\Service\DelegationService;
use App\Security\Application\Service\PermissionChecker;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction as P;
use App\Security\Domain\Enum\RoleCode;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\ForbiddenException;

/**
 * Règles d'une mission précise, en plus de la matrice et du circuit : demandeur, pôle qui valide,
 * rapport à rendre. Point d'entrée unique des actions de circuit ; gère aussi départs et retours.
 */
class MissionActionService
{
    private const DROITS = [
        'soumettre' => P::CREER, 'valider' => P::VALIDER, 'rejeter' => P::VALIDER, 'signer' => P::SIGNER,
        'valider_rapport' => P::VALIDER, 'renvoyer_rapport' => P::VALIDER, 'annuler' => null,
    ];

    public function __construct(
        private readonly CircuitEngine $engine,
        private readonly PermissionChecker $permissions,
        private readonly PerimetreService $perimetre,
        private readonly DelegationService $delegations,
        private readonly CalendrierService $calendrier,
        private readonly ParametreService $parametres,
    ) {
    }

    public function executer(Mission $mission, string $action, Utilisateur $acteur, ?string $motif = null): void
    {
        $this->autoriser($mission, $action, $acteur);
        $this->verifierPreconditions($mission, $action);

        $this->engine->appliquer($mission, $action, $acteur, $motif);

        match ($action) {
            'signer' => $mission->signer($acteur, $this->calendrier->ajouterJoursOuvres($mission->getDateFin(), $this->parametres->getInt(ParametreCle::DELAI_RAPPORT_MISSION))),
            'annuler' => $mission->noterMotif($motif),
            'renvoyer_rapport' => $mission->renvoyerRapport(),
            default => null,
        };
        if ($action === 'signer') {
            $this->synchroniser($mission);
        }
    }

    /**
     * Départ à la date de l'ordre signé, retour à la date de fin (comme la tâche de 0 h 05).
     *
     * @return bool vrai si la mission a changé d'étape
     */
    public function synchroniser(Mission $mission, ?\DateTimeImmutable $aujourdhui = null): bool
    {
        $jour = ($aujourdhui ?? new \DateTimeImmutable())->setTime(0, 0);
        $change = false;

        if ($mission->getStatut() === StatutMission::ORDRE_SIGNE && $mission->getDateDebut() <= $jour) {
            $this->engine->appliquerSysteme($mission, 'demarrer');
            $change = true;
        }
        if ($mission->getStatut() === StatutMission::EN_COURS && $mission->getDateFin() <= $jour) {
            $this->engine->appliquerSysteme($mission, 'terminer');
            $change = true;
        }

        return $change;
    }

    /**
     * @return list<string>
     */
    public function disponibles(Mission $mission, Utilisateur $acteur): array
    {
        $actions = [];
        foreach ($this->engine->transitionsPossibles($mission, $acteur) as $transition) {
            try {
                $this->autoriser($mission, $transition->action, $acteur);
                $actions[] = $transition->action;
            } catch (ForbiddenException) {
            }
        }

        return array_values(array_unique($actions));
    }

    public function autoriser(Mission $mission, string $action, Utilisateur $acteur): void
    {
        if (!isset(self::DROITS[$action]) && $action !== 'annuler') {
            throw new ForbiddenException('Cette étape est automatique.');
        }
        $droit = self::DROITS[$action];
        if ($droit !== null && !$this->permissions->peut($acteur, ModuleCode::MISSIONS, $droit)) {
            throw new ForbiddenException();
        }

        $autorise = match ($action) {
            'soumettre' => $mission->getCreateur() === $acteur,
            'valider', 'valider_rapport', 'renvoyer_rapport' => $this->instruitPourLePole($mission, $acteur),
            'rejeter' => $mission->getStatut() !== StatutMission::A_VALIDER || $this->instruitPourLePole($mission, $acteur),
            'annuler' => $mission->getCreateur() === $acteur || $this->instruitPourLePole($mission, $acteur),
            default => true,
        };
        if (!$autorise) {
            throw new ForbiddenException('Cette mission ne relève pas de vous à cette étape.');
        }
    }

    /** Membre de l'équipe : peut ouvrir la mission, y ajouter des photos. Le chef rend le rapport. */
    public function estMembre(Mission $mission, Utilisateur $acteur): bool
    {
        return $mission->aPourMembre($this->perimetre->portee($acteur)->agentId);
    }

    public function estChef(Mission $mission, Utilisateur $acteur): bool
    {
        $chef = $mission->getChef()?->getAgent()->getId();

        return $chef !== null && $chef === $this->perimetre->portee($acteur)->agentId;
    }

    private function instruitPourLePole(Mission $mission, Utilisateur $acteur): bool
    {
        return $this->delegations->aUnDesRoles($acteur, [RoleCode::ADJOINT, RoleCode::DIRECTEUR])
            || $this->perimetre->portee($acteur)->couvreUnite($mission->getUnite()->getId());
    }

    private function verifierPreconditions(Mission $mission, string $action): void
    {
        if ($action === 'soumettre' && ($mission->getMembres()->isEmpty() || $mission->getChef() === null)) {
            throw new DomainException('Composez l\'équipe (avec un chef de mission) avant de soumettre la demande.', 422);
        }
        if (\in_array($action, ['valider_rapport', 'renvoyer_rapport'], true) && $mission->getRapportDeposeAt() === null) {
            throw new DomainException('Aucun rapport déposé à examiner.', 409);
        }
    }
}
