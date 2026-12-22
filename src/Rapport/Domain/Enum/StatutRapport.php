<?php

namespace App\Rapport\Domain\Enum;

/**
 * Rapport de pôle : brouillon → soumis → validé par le pôle → consolidé → contrôlé → validé → archivé.
 * Les synthèses de la Direction passent directement du brouillon à consolidé.
 */
enum StatutRapport: string
{
    case BROUILLON = 'BROUILLON';
    case SOUMIS = 'SOUMIS';
    case VALIDE_POLE = 'VALIDE_POLE';
    case CONSOLIDE = 'CONSOLIDE';
    case CONTROLE = 'CONTROLE';
    case VALIDE = 'VALIDE';
    case ARCHIVE = 'ARCHIVE';

    /** Le rédacteur a remis son rapport : le délai de dépôt n'est plus en cause. */
    public function estRendu(): bool
    {
        return $this !== self::BROUILLON;
    }

    /** Le pôle a validé son rapport : il peut nourrir une synthèse. */
    public function estValideParLePole(): bool
    {
        return \in_array($this, [self::VALIDE_POLE, self::CONSOLIDE, self::CONTROLE, self::VALIDE, self::ARCHIVE], true);
    }
}
