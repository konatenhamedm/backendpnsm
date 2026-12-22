<?php

namespace App\Document\Domain\Circuit;

use App\Circuit\Domain\Model\CircuitDefinition;
use App\Circuit\Domain\Model\Transition;
use App\Document\Domain\Enum\StatutApprobation as S;
use App\Security\Domain\Enum\RoleCode as R;

/**
 * Bon de commande : rédigé par le demandeur, visé par la DAF (disponibilité budgétaire), signé par le Directeur.
 */
final class BonCommandeCircuit implements CircuitDefinition
{
    public const CODE = 'bon_commande';

    public function code(): string
    {
        return self::CODE;
    }

    public function transitions(): array
    {
        return [
            new Transition('soumettre_visa', [S::BROUILLON->value], S::EN_VISA->value),
            new Transition('viser', [S::EN_VISA->value], S::A_SIGNER->value, [R::DAF], separationDesTaches: true),
            new Transition('signer', [S::A_SIGNER->value], S::SIGNEE->value, [R::DIRECTEUR], separationDesTaches: true),
            new Transition('rejeter', [S::EN_VISA->value], S::BROUILLON->value, [R::DAF, R::DIRECTEUR, R::ADJOINT], motifObligatoire: true),
            new Transition('rejeter', [S::A_SIGNER->value], S::BROUILLON->value, [R::DIRECTEUR, R::ADJOINT], motifObligatoire: true),
        ];
    }
}
