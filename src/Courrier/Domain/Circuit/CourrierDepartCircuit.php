<?php

namespace App\Courrier\Domain\Circuit;

use App\Circuit\Domain\Model\CircuitDefinition;
use App\Circuit\Domain\Model\Transition;
use App\Courrier\Domain\Enum\StatutCourrier as S;
use App\Security\Domain\Enum\RoleCode as R;

/**
 * Rédacteur → visa du responsable de pôle ou de l'adjoint → signature du Directeur → envoi.
 */
final class CourrierDepartCircuit implements CircuitDefinition
{
    public const CODE = 'courrier_depart';

    public function code(): string
    {
        return self::CODE;
    }

    public function transitions(): array
    {
        return [
            new Transition('soumettre_visa', [S::BROUILLON->value], S::EN_VISA->value),
            new Transition('viser', [S::EN_VISA->value], S::A_SIGNER->value, [R::RESP_POLE, R::ADJOINT, R::DIRECTEUR], separationDesTaches: true),
            new Transition('rejeter', [S::EN_VISA->value], S::BROUILLON->value, [R::RESP_POLE, R::ADJOINT, R::DIRECTEUR], motifObligatoire: true),
            new Transition('signer', [S::A_SIGNER->value], S::SIGNE->value, [R::DIRECTEUR], separationDesTaches: true),
            new Transition('rejeter', [S::A_SIGNER->value], S::BROUILLON->value, [R::DIRECTEUR], motifObligatoire: true),
            new Transition('envoyer', [S::SIGNE->value], S::ENVOYE->value, [R::SECR_ACCUEIL, R::SECR_CENTRAL]),
            new Transition('cloturer', [S::ENVOYE->value], S::CLOTURE->value, [R::SECR_CENTRAL]),
            new Transition('archiver', [S::CLOTURE->value], S::ARCHIVE->value, [R::ARCHIVISTE]),
            new Transition('annuler', [S::BROUILLON->value], S::ANNULE->value, [], motifObligatoire: true),
        ];
    }
}
