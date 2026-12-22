<?php

namespace App\Mission\Application\Tache;

use App\Mission\Application\Service\MissionActionService;
use App\Mission\Domain\Enum\StatutMission;
use App\Mission\Domain\Repository\MissionRepositoryInterface;
use App\Planification\Domain\Model\TacheAutomatique;

/**
 * Passe les missions « en cours » à la date de départ de l'ordre signé et constate le retour à la date de fin.
 */
final class DepartsRetoursMissionTache implements TacheAutomatique
{
    public function __construct(private readonly MissionRepositoryInterface $missions, private readonly MissionActionService $actions)
    {
    }

    public function code(): string
    {
        return 'departs_retours_mission';
    }

    public function libelle(): string
    {
        return 'Départs et retours de mission';
    }

    public function frequence(): string
    {
        return '5 0 * * *';
    }

    public function executer(): int
    {
        $changees = 0;
        foreach ($this->missions->findParStatuts([StatutMission::ORDRE_SIGNE, StatutMission::EN_COURS]) as $mission) {
            if ($this->actions->synchroniser($mission)) {
                $this->missions->save($mission);
                ++$changees;
            }
        }

        return $changees;
    }
}
