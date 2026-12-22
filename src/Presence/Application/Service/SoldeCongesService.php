<?php

namespace App\Presence\Application\Service;

use App\Organisation\Domain\Entity\Agent;
use App\Parametrage\Application\Service\ParametreCle;
use App\Parametrage\Application\Service\ParametreService;
use App\Presence\Domain\Repository\AbsenceRepositoryInterface;

/**
 * Solde de congés annuels : droits de l'année (paramètre) moins les jours accordés ; les demandes en cours sont signalées.
 */
class SoldeCongesService
{
    public function __construct(private readonly AbsenceRepositoryInterface $absences, private readonly ParametreService $parametres)
    {
    }

    /**
     * @return array{annee: int, acquis: int, pris: int, enCours: int, restant: int}
     */
    public function pour(Agent $agent, int $annee): array
    {
        $acquis = $this->parametres->getInt(ParametreCle::CONGES_ANNUELS);
        $pris = $this->absences->joursDeCongeAnnee($agent, $annee, true);
        $total = $this->absences->joursDeCongeAnnee($agent, $annee, false);

        return ['annee' => $annee, 'acquis' => $acquis, 'pris' => $pris, 'enCours' => $total - $pris, 'restant' => $acquis - $pris];
    }
}
