<?php

namespace App\Reunion\Domain\Circuit;

use App\Circuit\Domain\Model\CircuitDefinition;
use App\Circuit\Domain\Model\Transition;
use App\Reunion\Domain\Enum\StatutReunion as S;
use App\Security\Domain\Enum\RoleCode as R;

/**
 * Convocation → séance (liste de présence par QR) → compte rendu déposé → validé ou renvoyé → clôture.
 * L'organisateur conduit toutes les étapes sauf la validation du compte rendu (Direction).
 */
final class ReunionCircuit implements CircuitDefinition
{
    public const CODE = 'reunion';

    public function code(): string
    {
        return self::CODE;
    }

    public function transitions(): array
    {
        return [
            new Transition('convoquer', [S::PLANIFIEE->value], S::CONVOQUEE->value),
            new Transition('ouvrir', [S::CONVOQUEE->value], S::EN_COURS->value),
            new Transition('deposer_cr', [S::EN_COURS->value], S::CR_REDIGE->value),
            new Transition('valider_cr', [S::CR_REDIGE->value], S::CR_VALIDE->value, [R::DIRECTEUR]),
            new Transition('renvoyer_cr', [S::CR_REDIGE->value], S::EN_COURS->value, [R::DIRECTEUR], motifObligatoire: true),
            new Transition('cloturer', [S::CR_VALIDE->value], S::CLOTUREE->value),
            new Transition('annuler', [S::PLANIFIEE->value, S::CONVOQUEE->value], S::ANNULEE->value, [], motifObligatoire: true),
        ];
    }
}
