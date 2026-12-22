<?php

namespace App\Projet\Application\Service;

use App\Circuit\Application\Service\CircuitEngine;
use App\Organisation\Application\Service\PerimetreService;
use App\Parametrage\Application\Service\ParametreCle;
use App\Parametrage\Application\Service\ParametreService;
use App\Projet\Domain\Entity\Jalon;
use App\Projet\Domain\Entity\Projet;
use App\Projet\Domain\Enum\StatutJalon;
use App\Projet\Domain\Enum\StatutProjet;
use App\Security\Application\Service\DelegationService;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\RoleCode;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\ForbiddenException;

/**
 * Règles d'un projet précis : qui le pilote (son responsable, ou le responsable du pôle), qui met à jour un jalon,
 * qui fixe les poids, et ce qu'il faut pour démarrer ou clôturer.
 */
class ProjetActionService
{
    public function __construct(
        private readonly CircuitEngine $engine,
        private readonly PerimetreService $perimetre,
        private readonly DelegationService $delegations,
        private readonly ParametreService $parametres,
    ) {
    }

    public function executer(Projet $projet, string $action, Utilisateur $acteur, ?string $motif): void
    {
        $this->peutPiloter($projet, $acteur) || throw new ForbiddenException('Seuls le responsable du projet et son pôle conduisent le projet.');
        if ($action === 'demarrer' && ($projet->getJalons()->isEmpty() || $projet->poidsTotal() !== 100)) {
            throw new DomainException(sprintf('Le total des poids des jalons doit faire 100 %% pour démarrer (actuellement %d %%).', $projet->poidsTotal()), 422);
        }
        if ($action === 'cloturer' && $projet->getJalons()->exists(static fn ($k, Jalon $j) => $j->getStatut() !== StatutJalon::TERMINE)) {
            throw new DomainException('Tous les jalons doivent être terminés pour clôturer le projet.', 409);
        }

        $this->engine->appliquer($projet, $action, $acteur, $motif);
        \in_array($action, ['suspendre', 'cloturer'], true) && $projet->noterMotif($motif);
    }

    /** Le responsable du projet, le responsable du pôle (périmètre de pôle), le Directeur et l'Adjoint. */
    public function peutPiloter(Projet $projet, Utilisateur $acteur): bool
    {
        $portee = $this->perimetre->portee($acteur);

        return $projet->getResponsable()->getId() === $portee->agentId
            || $projet->getCreateur() === $acteur
            || $this->delegations->aUnDesRoles($acteur, [RoleCode::DIRECTEUR, RoleCode::ADJOINT])
            || (!$portee->programme && $portee->couvreUnite($projet->getUnite()->getId()));
    }

    /** Un jalon est mis à jour par son responsable ou par le responsable du projet, tant que le projet est en cours. */
    public function peutAvancerJalon(Projet $projet, Jalon $jalon, Utilisateur $acteur): bool
    {
        return $jalon->getResponsable()?->getCompte() === $acteur || $this->peutPiloter($projet, $acteur);
    }

    /** Selon le paramètre, les poids sont fixés par la Direction ou par le responsable du projet. */
    public function peutFixerPoids(Projet $projet, Utilisateur $acteur): bool
    {
        return $this->parametres->getBool(ParametreCle::POIDS_JALONS_PAR_DIRECTION)
            ? $this->delegations->aUnDesRoles($acteur, [RoleCode::DIRECTEUR, RoleCode::ADJOINT])
            : $this->peutPiloter($projet, $acteur);
    }

    public function peutModifierFiche(Projet $projet, Utilisateur $acteur): bool
    {
        return $projet->getStatut() !== StatutProjet::TERMINE && $this->peutPiloter($projet, $acteur);
    }

    /**
     * @return list<string>
     */
    public function disponibles(Projet $projet, Utilisateur $acteur): array
    {
        if (!$this->peutPiloter($projet, $acteur)) {
            return [];
        }

        return array_values(array_unique(array_map(static fn ($t) => $t->action, $this->engine->transitionsPossibles($projet, $acteur))));
    }
}
