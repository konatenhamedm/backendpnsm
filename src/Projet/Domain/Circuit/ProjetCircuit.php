<?php

namespace App\Projet\Domain\Circuit;

use App\Circuit\Domain\Model\CircuitDefinition;
use App\Circuit\Domain\Model\Transition;
use App\Projet\Domain\Enum\StatutProjet as S;

/**
 * Cycle de vie d'un projet. Les droits (responsable du projet, pôle) sont vérifiés par ProjetActionService.
 */
final class ProjetCircuit implements CircuitDefinition
{
    public const CODE = 'projet';

    public function code(): string
    {
        return self::CODE;
    }

    public function transitions(): array
    {
        return [
            new Transition('demarrer', [S::EN_PREPARATION->value], S::EN_COURS->value),
            new Transition('suspendre', [S::EN_COURS->value], S::SUSPENDU->value, [], motifObligatoire: true),
            new Transition('reprendre', [S::SUSPENDU->value], S::EN_COURS->value),
            new Transition('cloturer', [S::EN_COURS->value, S::SUSPENDU->value], S::TERMINE->value),
        ];
    }
}
