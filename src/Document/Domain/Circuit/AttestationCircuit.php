<?php

namespace App\Document\Domain\Circuit;

use App\Circuit\Domain\Model\CircuitDefinition;
use App\Circuit\Domain\Model\Transition;
use App\Document\Domain\Enum\StatutApprobation as S;
use App\Security\Domain\Enum\RoleCode as R;

/**
 * Attestation : préparée par le secrétariat ou les ressources humaines, signée par le Directeur. Un rejet la renvoie en brouillon, avec son motif.
 */
final class AttestationCircuit implements CircuitDefinition
{
    public const CODE = 'attestation';

    public function code(): string
    {
        return self::CODE;
    }

    public function transitions(): array
    {
        return [
            new Transition('soumettre_visa', [S::BROUILLON->value], S::A_SIGNER->value),
            new Transition('signer', [S::A_SIGNER->value], S::SIGNEE->value, [R::DIRECTEUR], separationDesTaches: true),
            new Transition('rejeter', [S::A_SIGNER->value], S::BROUILLON->value, [R::DIRECTEUR, R::ADJOINT], motifObligatoire: true),
        ];
    }
}
