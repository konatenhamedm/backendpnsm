<?php

namespace App\Presence\Domain\Circuit;

use App\Circuit\Domain\Model\CircuitDefinition;
use App\Circuit\Domain\Model\Transition;
use App\Presence\Domain\Enum\StatutAbsence as S;
use App\Security\Domain\Enum\RoleCode as R;

/**
 * Agent → avis du responsable de pôle → vérification du solde et de la conformité
 * (secrétariat central ou ressources humaines) → décision du Directeur. Tout refus est motivé.
 */
final class AbsenceCircuit implements CircuitDefinition
{
    public const CODE = 'absence';

    public function code(): string
    {
        return self::CODE;
    }

    public function transitions(): array
    {
        return [
            new Transition('avis', [S::SOUMISE->value], S::AVIS_DONNE->value, [R::RESP_POLE, R::ADJOINT, R::DIRECTEUR], separationDesTaches: true),
            new Transition('verifier', [S::AVIS_DONNE->value], S::VERIFIEE->value, [R::SECR_CENTRAL, R::RH], separationDesTaches: true),
            new Transition('accorder', [S::VERIFIEE->value], S::ACCORDEE->value, [R::DIRECTEUR], separationDesTaches: true),
            new Transition('refuser', [S::AVIS_DONNE->value], S::REFUSEE->value, [R::SECR_CENTRAL, R::RH], motifObligatoire: true, separationDesTaches: true),
            new Transition('refuser', [S::VERIFIEE->value], S::REFUSEE->value, [R::DIRECTEUR], motifObligatoire: true, separationDesTaches: true),
            // Un arrêt de travail est accordé dès son dépôt (étape automatique).
            new Transition('accorder_arret', [S::SOUMISE->value], S::ACCORDEE->value, [R::ADMIN]),
            new Transition('annuler', [S::SOUMISE->value, S::AVIS_DONNE->value, S::VERIFIEE->value], S::ANNULEE->value),
        ];
    }
}
