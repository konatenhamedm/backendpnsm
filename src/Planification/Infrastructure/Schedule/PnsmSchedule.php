<?php

namespace App\Planification\Infrastructure\Schedule;

use App\Planification\Application\Message\ExecuterTache;
use App\Planification\Application\Service\TacheRunner;
use Symfony\Component\Scheduler\Attribute\AsSchedule;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Schedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;

/**
 * Horaire de la plateforme : une ligne par tâche déclarée, heure d'Abidjan.
 * Lancé par : php bin/console messenger:consume scheduler_pnsm
 */
#[AsSchedule('pnsm')]
final class PnsmSchedule implements ScheduleProviderInterface
{
    public function __construct(private readonly TacheRunner $runner)
    {
    }

    public function getSchedule(): Schedule
    {
        $schedule = new Schedule();
        foreach ($this->runner->taches() as $tache) {
            $schedule->add(RecurringMessage::cron($tache->frequence(), new ExecuterTache($tache->code()), new \DateTimeZone(TacheRunner::FUSEAU)));
        }

        return $schedule;
    }
}
