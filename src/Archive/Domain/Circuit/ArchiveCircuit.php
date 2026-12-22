<?php

namespace App\Archive\Domain\Circuit;

use App\Archive\Domain\Enum\StatutArchive as S;
use App\Circuit\Domain\Model\CircuitDefinition;
use App\Circuit\Domain\Model\Transition;
use App\Security\Domain\Enum\RoleCode as R;

/**
 * Versement automatique → classement par l'archiviste → décision à l'échéance : conservation définitive ou destruction.
 */
final class ArchiveCircuit implements CircuitDefinition
{
    public const CODE = 'archive';

    public function code(): string
    {
        return self::CODE;
    }

    public function transitions(): array
    {
        return [
            new Transition('classer', [S::A_CLASSER->value], S::CLASSEE->value, [R::ARCHIVISTE]),
            new Transition('conserver', [S::CLASSEE->value], S::CONSERVEE->value, [R::ARCHIVISTE]),
            new Transition('detruire', [S::CLASSEE->value], S::DETRUITE->value, [R::ARCHIVISTE], motifObligatoire: true),
        ];
    }
}
