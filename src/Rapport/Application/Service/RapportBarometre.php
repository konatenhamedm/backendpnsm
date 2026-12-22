<?php

namespace App\Rapport\Application\Service;

use App\Parametrage\Application\Service\EtatEcheance;
use App\Planification\Domain\Model\IndicateurBarometre;
use App\Rapport\Domain\Enum\StatutRapport;
use App\Rapport\Domain\Repository\RapportRepositoryInterface;

final class RapportBarometre implements IndicateurBarometre
{
    public function __construct(private readonly RapportRepositoryInterface $rapports, private readonly RapportPresenter $presenter)
    {
    }

    public function ligne(): string
    {
        $parStatut = $this->rapports->compterParStatut();
        $valides = ($parStatut[StatutRapport::VALIDE->value] ?? 0) + ($parStatut[StatutRapport::ARCHIVE->value] ?? 0);
        $enRetard = \count(array_filter($this->rapports->findNonRendus(), fn ($r) => $this->presenter->etat($r)->couleur === EtatEcheance::ROUGE));

        return sprintf('Rapports d\'activité : %d validés, %d en circuit, %d en retard de dépôt.', $valides, array_sum($parStatut) - $valides - ($parStatut[StatutRapport::BROUILLON->value] ?? 0), $enRetard);
    }
}
