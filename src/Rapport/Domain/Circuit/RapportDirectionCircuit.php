<?php

namespace App\Rapport\Domain\Circuit;

use App\Circuit\Domain\Model\CircuitDefinition;
use App\Circuit\Domain\Model\Transition;
use App\Rapport\Domain\Enum\StatutRapport as S;
use App\Security\Domain\Enum\RoleCode as R;

/**
 * Synthèse de la Direction (mensuel, trimestriel, annuel) : rédigée par le suivi-évaluation, sans étape « validé par le pôle ».
 */
final class RapportDirectionCircuit implements CircuitDefinition
{
    public const CODE = 'rapport_direction';

    public function code(): string
    {
        return self::CODE;
    }

    public function transitions(): array
    {
        return [
            new Transition('consolider', [S::BROUILLON->value], S::CONSOLIDE->value, [R::SUIVI_EVAL]),
            ...RapportPoleCircuit::fin(),
        ];
    }
}
