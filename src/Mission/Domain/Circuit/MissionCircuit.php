<?php

namespace App\Mission\Domain\Circuit;

use App\Circuit\Domain\Model\CircuitDefinition;
use App\Circuit\Domain\Model\Transition;
use App\Mission\Domain\Enum\StatutMission as S;
use App\Security\Domain\Enum\RoleCode as R;

/**
 * Demande de l'agent → validation du responsable de pôle → signature du Directeur → départ et retour
 * (automatiques aux dates de l'ordre) → rapport validé par le pôle, qui clôture la mission.
 */
final class MissionCircuit implements CircuitDefinition
{
    public const CODE = 'mission';

    public function code(): string
    {
        return self::CODE;
    }

    public function transitions(): array
    {
        $pole = [R::RESP_POLE, R::ADJOINT, R::DIRECTEUR];

        return [
            new Transition('soumettre', [S::BROUILLON->value], S::A_VALIDER->value),
            new Transition('valider', [S::A_VALIDER->value], S::A_SIGNER->value, $pole, separationDesTaches: true),
            new Transition('rejeter', [S::A_VALIDER->value], S::BROUILLON->value, $pole, motifObligatoire: true),
            new Transition('signer', [S::A_SIGNER->value], S::ORDRE_SIGNE->value, [R::DIRECTEUR], separationDesTaches: true),
            new Transition('rejeter', [S::A_SIGNER->value], S::BROUILLON->value, [R::DIRECTEUR, R::ADJOINT], motifObligatoire: true),
            new Transition('demarrer', [S::ORDRE_SIGNE->value], S::EN_COURS->value, [R::ADMIN]),
            new Transition('terminer', [S::EN_COURS->value], S::TERMINEE->value, [R::ADMIN]),
            new Transition('valider_rapport', [S::TERMINEE->value], S::CLOTUREE->value, $pole, separationDesTaches: true),
            new Transition('renvoyer_rapport', [S::TERMINEE->value], S::TERMINEE->value, $pole, motifObligatoire: true),
            new Transition('annuler', [S::BROUILLON->value, S::A_VALIDER->value, S::A_SIGNER->value, S::ORDRE_SIGNE->value], S::ANNULEE->value, [], motifObligatoire: true),
        ];
    }
}
