<?php

namespace App\Rapport\Domain\Circuit;

use App\Circuit\Domain\Model\CircuitDefinition;
use App\Circuit\Domain\Model\Transition;
use App\Rapport\Domain\Enum\StatutRapport as S;
use App\Security\Domain\Enum\RoleCode as R;

/**
 * Rapport d'un pôle : rédacteur → responsable de pôle → suivi-évaluation (consolidation) → contrôle → Directeur → archives.
 * Le Directeur rejette toujours avec un motif, en choisissant l'étape de reprise.
 */
final class RapportPoleCircuit implements CircuitDefinition
{
    public const CODE = 'rapport_pole';

    public function code(): string
    {
        return self::CODE;
    }

    public function transitions(): array
    {
        $pole = [R::RESP_POLE, R::ADJOINT, R::DIRECTEUR];

        return [
            new Transition('soumettre', [S::BROUILLON->value], S::SOUMIS->value),
            new Transition('valider_pole', [S::SOUMIS->value], S::VALIDE_POLE->value, $pole, separationDesTaches: true),
            new Transition('renvoyer', [S::SOUMIS->value], S::BROUILLON->value, $pole, motifObligatoire: true),
            new Transition('consolider', [S::VALIDE_POLE->value], S::CONSOLIDE->value, [R::SUIVI_EVAL]),
            new Transition('renvoyer_au_pole', [S::VALIDE_POLE->value], S::BROUILLON->value, [R::SUIVI_EVAL], motifObligatoire: true),
            ...self::fin(),
            new Transition('rejeter_vers_pole', [S::CONTROLE->value], S::VALIDE_POLE->value, [R::DIRECTEUR], motifObligatoire: true),
        ];
    }

    /**
     * Étapes communes aux deux circuits : contrôle, décision du Directeur, archivage.
     *
     * @return list<Transition>
     */
    public static function fin(): array
    {
        return [
            new Transition('controler', [S::CONSOLIDE->value], S::CONTROLE->value, [R::CONTROLEUR], separationDesTaches: true),
            new Transition('valider', [S::CONTROLE->value], S::VALIDE->value, [R::DIRECTEUR], separationDesTaches: true),
            new Transition('rejeter_vers_brouillon', [S::CONTROLE->value], S::BROUILLON->value, [R::DIRECTEUR], motifObligatoire: true),
            new Transition('rejeter_vers_consolide', [S::CONTROLE->value], S::CONSOLIDE->value, [R::DIRECTEUR], motifObligatoire: true),
            new Transition('archiver', [S::VALIDE->value], S::ARCHIVE->value, [R::ARCHIVISTE]),
        ];
    }
}
