<?php

namespace App\Courrier\Domain\Circuit;

use App\Circuit\Domain\Model\CircuitDefinition;
use App\Circuit\Domain\Model\Transition;
use App\Courrier\Domain\Enum\StatutCourrier as S;
use App\Security\Domain\Enum\RoleCode as R;

/**
 * Accueil → secrétariat central → pôle pilote → visa → signature du Directeur → clôture → archives.
 */
final class CourrierArriveeCircuit implements CircuitDefinition
{
    public const CODE = 'courrier_arrivee';

    public function code(): string
    {
        return self::CODE;
    }

    public function transitions(): array
    {
        return [
            new Transition('transmettre', [S::ENREGISTRE->value], S::TRANSMIS->value, [R::SECR_ACCUEIL, R::SECR_CENTRAL]),
            new Transition('imputer', [S::TRANSMIS->value], S::IMPUTE->value, [R::DIRECTEUR, R::SECR_CENTRAL]),
            new Transition('prendre_en_charge', [S::IMPUTE->value], S::EN_TRAITEMENT->value),
            new Transition('soumettre_visa', [S::EN_TRAITEMENT->value], S::EN_VISA->value),
            new Transition('signer', [S::EN_VISA->value], S::REPONDU->value, [R::DIRECTEUR]),
            new Transition('rejeter', [S::EN_VISA->value], S::EN_TRAITEMENT->value, [R::DIRECTEUR], motifObligatoire: true),
            new Transition('cloturer', [S::REPONDU->value], S::CLOTURE->value, [R::SECR_CENTRAL]),
            new Transition('archiver', [S::CLOTURE->value], S::ARCHIVE->value, [R::ARCHIVISTE]),
            new Transition('classer', [S::IMPUTE->value, S::EN_TRAITEMENT->value], S::CLASSE_SANS_SUITE->value),
            new Transition('annuler', [S::ENREGISTRE->value, S::TRANSMIS->value, S::IMPUTE->value], S::ANNULE->value, [R::DIRECTEUR, R::SECR_CENTRAL], motifObligatoire: true),
        ];
    }
}
