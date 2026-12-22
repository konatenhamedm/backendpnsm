<?php

namespace App\Courrier\Application\Service;

use App\Courrier\Domain\Repository\CourrierRepositoryInterface;
use App\Parametrage\Application\Service\EcheanceService;
use App\Parametrage\Application\Service\EtatEcheance;
use App\Planification\Domain\Model\IndicateurBarometre;

final class CourrierBarometre implements IndicateurBarometre
{
    public function __construct(private readonly CourrierRepositoryInterface $courriers, private readonly EcheanceService $echeances)
    {
    }

    public function ligne(): string
    {
        $compte = [EtatEcheance::VERT => 0, EtatEcheance::ORANGE => 0, EtatEcheance::ROUGE => 0];
        foreach ($this->courriers->findAvecEcheanceEnCours() as $courrier) {
            ++$compte[$this->echeances->evaluer($courrier->getEcheance(), $courrier->getDelaiJours(), false)->couleur];
        }

        return sprintf('Courriers en cours : %d dans les délais, %d proches de l\'échéance, %d en retard.', $compte[EtatEcheance::VERT], $compte[EtatEcheance::ORANGE], $compte[EtatEcheance::ROUGE]);
    }
}
