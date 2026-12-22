<?php

namespace App\Document\Domain\Circuit;

use App\Circuit\Domain\Model\CircuitDefinition;
use App\Circuit\Domain\Model\Transition;
use App\Document\Domain\Enum\StatutNote as S;
use App\Security\Domain\Enum\RoleCode as R;

/**
 * Rédaction → signature du Directeur → publication et diffusion. Une note s'abroge, elle ne se supprime pas.
 */
final class NoteServiceCircuit implements CircuitDefinition
{
    public const CODE = 'note_service';

    public function code(): string
    {
        return self::CODE;
    }

    public function transitions(): array
    {
        return [
            new Transition('soumettre_visa', [S::BROUILLON->value], S::EN_VISA->value),
            new Transition('signer', [S::EN_VISA->value], S::SIGNEE->value, [R::DIRECTEUR], separationDesTaches: true),
            new Transition('rejeter', [S::EN_VISA->value], S::BROUILLON->value, [R::DIRECTEUR, R::ADJOINT], motifObligatoire: true),
            new Transition('publier', [S::SIGNEE->value], S::PUBLIEE->value, [R::SECR_CENTRAL, R::DIRECTEUR]),
            new Transition('abroger', [S::PUBLIEE->value], S::ABROGEE->value, [R::DIRECTEUR], motifObligatoire: true),
        ];
    }
}
