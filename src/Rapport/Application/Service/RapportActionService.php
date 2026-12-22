<?php

namespace App\Rapport\Application\Service;

use App\Circuit\Application\Service\CircuitEngine;
use App\Organisation\Application\Service\PerimetreService;
use App\Rapport\Domain\Entity\Rapport;
use App\Rapport\Domain\Enum\StatutRapport;
use App\Security\Application\Service\DelegationService;
use App\Security\Application\Service\PermissionChecker;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction as P;
use App\Security\Domain\Enum\RoleCode;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\ForbiddenException;

/**
 * Règles d'un rapport précis, en plus de la matrice et du circuit : rédacteur et pôle, rubriques complètes.
 * Point d'entrée unique des actions de circuit ; chaque remise (soumission, consolidation) crée une version.
 */
class RapportActionService
{
    private const DROITS = [
        'soumettre' => P::CREER, 'valider_pole' => P::VALIDER, 'renvoyer' => P::VALIDER, 'consolider' => P::TRAITER, 'renvoyer_au_pole' => P::TRAITER,
        'controler' => P::VALIDER, 'valider' => P::VALIDER, 'rejeter_vers_brouillon' => P::VALIDER, 'rejeter_vers_pole' => P::VALIDER,
        'rejeter_vers_consolide' => P::VALIDER, 'archiver' => P::ARCHIVER,
    ];

    public function __construct(
        private readonly CircuitEngine $engine,
        private readonly PermissionChecker $permissions,
        private readonly PerimetreService $perimetre,
        private readonly DelegationService $delegations,
    ) {
    }

    public function executer(Rapport $rapport, string $action, Utilisateur $acteur, ?string $motif = null): void
    {
        $this->autoriser($rapport, $action, $acteur);
        if (\in_array($action, ['soumettre', 'consolider'], true) && ($vides = $rapport->rubriquesVides()) !== []) {
            throw new DomainException('Complétez toutes les rubriques avant de remettre le rapport : ' . implode(', ', $vides) . '.', 422);
        }

        $this->engine->appliquer($rapport, $action, $acteur, $motif);

        if (\in_array($action, ['soumettre', 'consolider'], true)) {
            $rapport->enregistrerVersion($acteur, $action, new \DateTimeImmutable());
            $rapport->noterRetour(null);
        } elseif (str_starts_with($action, 'rejeter') || str_starts_with($action, 'renvoyer')) {
            $rapport->noterRetour($motif);
        }
    }

    public function autoriser(Rapport $rapport, string $action, Utilisateur $acteur): void
    {
        $droit = self::DROITS[$action] ?? throw new ForbiddenException('Action inconnue.');
        $this->permissions->peut($acteur, ModuleCode::RAPPORTS, $droit) || throw new ForbiddenException();

        if ($action === 'soumettre' && !$this->peutRediger($rapport, $acteur)) {
            throw new ForbiddenException('Seuls le rédacteur et son responsable de pôle remettent ce rapport.');
        }
        if (\in_array($action, ['valider_pole', 'renvoyer'], true) && !$this->instruitPourLePole($rapport, $acteur)) {
            throw new ForbiddenException('Ce rapport ne relève pas de votre pôle.');
        }
        if (\in_array($action, ['valider_pole', 'renvoyer'], true) && $rapport->dernierAuteurDeRemise() === $acteur) {
            throw new ForbiddenException('Vous avez remis ce rapport : un autre responsable doit le valider.');
        }
    }

    /** Le rédacteur et le responsable de son pôle modifient le rapport tant qu'il est en brouillon. */
    public function peutModifier(Rapport $rapport, Utilisateur $acteur): bool
    {
        return $rapport->getStatut() === StatutRapport::BROUILLON && $this->peutRediger($rapport, $acteur);
    }

    /**
     * @return list<string>
     */
    public function disponibles(Rapport $rapport, Utilisateur $acteur): array
    {
        $actions = [];
        foreach ($this->engine->transitionsPossibles($rapport, $acteur) as $transition) {
            try {
                $this->autoriser($rapport, $transition->action, $acteur);
                $actions[] = $transition->action;
            } catch (ForbiddenException) {
            }
        }

        return array_values(array_unique($actions));
    }

    private function peutRediger(Rapport $rapport, Utilisateur $acteur): bool
    {
        if ($rapport->getRedacteur() === $acteur) {
            return true;
        }
        $portee = $this->perimetre->portee($acteur);

        return !$rapport->estDeDirection() && !$portee->programme && $portee->couvreUnite($rapport->getUnite()->getId());
    }

    private function instruitPourLePole(Rapport $rapport, Utilisateur $acteur): bool
    {
        return $this->delegations->aUnDesRoles($acteur, [RoleCode::ADJOINT, RoleCode::DIRECTEUR])
            || $this->perimetre->portee($acteur)->couvreUnite($rapport->getUnite()->getId());
    }
}
