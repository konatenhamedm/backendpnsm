<?php

namespace App\Courrier\Application\Service;

use App\Circuit\Application\Service\CircuitEngine;
use App\Courrier\Domain\Entity\Courrier;
use App\Courrier\Domain\Enum\MentionImputation;
use App\Courrier\Domain\Enum\SensCourrier;
use App\Courrier\Domain\Enum\StatutCourrier;
use App\Organisation\Application\Service\PerimetreService;
use App\Security\Application\Service\DelegationService;
use App\Security\Application\Service\PermissionChecker;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction as P;
use App\Security\Domain\Enum\RoleCode;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\ForbiddenException;

/**
 * Règles d'un courrier précis, en plus de la matrice et du circuit : qui est pilote,
 * quel pôle vise un courrier départ, qui peut rédiger. Point d'entrée unique des actions de circuit.
 */
class CourrierActionService
{
    /** Droit de la matrice exigé par action (null : le rôle du circuit suffit). */
    private const DROITS = [
        'transmettre' => P::CREER, 'imputer' => P::IMPUTER, 'prendre_en_charge' => P::TRAITER, 'soumettre_visa' => P::TRAITER,
        'viser' => P::VALIDER, 'rejeter' => P::VALIDER, 'signer' => P::SIGNER, 'cloturer' => P::TRAITER, 'envoyer' => P::CREER,
        'archiver' => P::ARCHIVER, 'classer' => P::TRAITER, 'annuler' => null,
    ];

    public function __construct(
        private readonly CircuitEngine $engine,
        private readonly PermissionChecker $permissions,
        private readonly PerimetreService $perimetre,
        private readonly DelegationService $delegations,
    ) {
    }

    public function executer(Courrier $courrier, string $action, Utilisateur $acteur, ?string $motif = null): void
    {
        $this->autoriser($courrier, $action, $acteur);
        if ($action === 'soumettre_visa' && \in_array($courrier->getStatut(), [StatutCourrier::BROUILLON, StatutCourrier::EN_TRAITEMENT], true) && trim((string) $courrier->getCorps()) === '') {
            throw new DomainException('Rédigez d\'abord la réponse avant de la soumettre au visa.', 422);
        }

        $this->engine->appliquer($courrier, $action, $acteur, $motif);

        match ($action) {
            'signer' => $courrier->signer($acteur),
            'annuler', 'classer' => $courrier->noterMotif($motif),
            'prendre_en_charge' => $courrier->getPilote()?->accuserReception(),
            default => null,
        };
    }

    /**
     * Actions que ce compte peut lancer maintenant sur ce courrier (de quoi dessiner les boutons).
     *
     * @return list<string>
     */
    public function disponibles(Courrier $courrier, Utilisateur $acteur): array
    {
        $actions = [];
        foreach ($this->engine->transitionsPossibles($courrier, $acteur) as $transition) {
            try {
                $this->autoriser($courrier, $transition->action, $acteur);
                $actions[] = $transition->action;
            } catch (ForbiddenException) {
            }
        }

        return array_values(array_unique($actions));
    }

    public function autoriser(Courrier $courrier, string $action, Utilisateur $acteur): void
    {
        $droit = self::DROITS[$action] ?? null;
        if ($droit !== null && !$this->permissions->peut($acteur, ModuleCode::COURRIER, $droit)) {
            throw new ForbiddenException();
        }

        $depart = $courrier->getSens() === SensCourrier::DEPART;
        $autorise = match ($action) {
            'soumettre_visa' => $depart ? $courrier->getCreateur() === $acteur : $this->estPilote($courrier, $acteur),
            'prendre_en_charge' => $this->estPilote($courrier, $acteur),
            'classer' => $this->estPilote($courrier, $acteur) && $courrier->aLaMention(MentionImputation::CLASSER),
            'viser', 'rejeter' => !$depart || $courrier->getStatut() !== StatutCourrier::EN_VISA || $this->viseLEmetteur($courrier, $acteur),
            'annuler' => !$depart || $courrier->getCreateur() === $acteur || $this->delegations->aUnDesRoles($acteur, [RoleCode::SECR_CENTRAL]),
            default => true,
        };
        if (!$autorise) {
            throw new ForbiddenException('Ce courrier ne relève pas de vous à cette étape.');
        }
    }

    /**
     * Pilote : l'agent imputé, ou le responsable de l'unité imputée comme pilote.
     */
    public function estPilote(Courrier $courrier, Utilisateur $acteur): bool
    {
        $pilote = $courrier->getPilote();
        if ($pilote === null) {
            return false;
        }
        $portee = $this->perimetre->portee($acteur);

        return ($pilote->getAgent() !== null && $pilote->getAgent()->getId() === $portee->agentId)
            || ($pilote->getUnite() !== null && \in_array($pilote->getUnite()->getId(), $portee->uniteIds, true));
    }

    public function peutRedigerLaReponse(Courrier $courrier, Utilisateur $acteur): bool
    {
        return match ($courrier->getStatut()) {
            StatutCourrier::BROUILLON => $courrier->getCreateur() === $acteur,
            StatutCourrier::EN_TRAITEMENT => $this->estPilote($courrier, $acteur) && $this->permissions->peut($acteur, ModuleCode::COURRIER, P::TRAITER),
            default => false,
        };
    }

    private function viseLEmetteur(Courrier $courrier, Utilisateur $acteur): bool
    {
        return $this->delegations->aUnDesRoles($acteur, [RoleCode::ADJOINT, RoleCode::DIRECTEUR])
            || $this->perimetre->portee($acteur)->couvreUnite($courrier->getUniteEmettrice()?->getId());
    }
}
