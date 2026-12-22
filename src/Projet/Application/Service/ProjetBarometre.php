<?php

namespace App\Projet\Application\Service;

use App\Planification\Domain\Model\IndicateurBarometre;
use App\Projet\Domain\Enum\Meteo;
use App\Projet\Domain\Enum\StatutProjet;
use App\Projet\Domain\Model\VisibiliteProjet;
use App\Projet\Domain\Repository\ProjetRepositoryInterface;

final class ProjetBarometre implements IndicateurBarometre
{
    public function __construct(private readonly ProjetRepositoryInterface $projets, private readonly SuiviProjetService $suivi)
    {
    }

    public function ligne(): string
    {
        $meteo = array_fill_keys(array_column(Meteo::cases(), 'value'), 0);
        $actifs = array_filter($this->projets->findVisibles(new VisibiliteProjet(0, null, [], true), null, null, null), static fn ($p) => $p->getStatut() !== StatutProjet::TERMINE);
        foreach ($actifs as $projet) {
            ++$meteo[$this->suivi->evaluer($projet)['meteo']->value];
        }

        return sprintf('Projets en cours : %d dans les temps, %d à surveiller, %d en difficulté.', $meteo['VERT'], $meteo['ORANGE'], $meteo['ROUGE']);
    }
}
