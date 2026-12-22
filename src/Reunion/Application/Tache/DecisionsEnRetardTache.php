<?php

namespace App\Reunion\Application\Tache;

use App\Planification\Domain\Model\TacheAutomatique;
use App\Reunion\Application\Service\ReunionNotifier;
use App\Reunion\Domain\Repository\ReunionRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Signale, une seule fois, au responsable et à l'organisateur les décisions dont l'échéance est dépassée.
 */
final class DecisionsEnRetardTache implements TacheAutomatique
{
    public function __construct(
        private readonly ReunionRepositoryInterface $reunions,
        private readonly ReunionNotifier $notifier,
        private readonly EntityManagerInterface $em,
    ) {
    }

    public function code(): string
    {
        return 'decisions_en_retard';
    }

    public function libelle(): string
    {
        return 'Décisions de réunion en retard';
    }

    public function frequence(): string
    {
        return '0 8 * * *';
    }

    public function executer(): int
    {
        $maintenant = new \DateTimeImmutable();
        $decisions = $this->reunions->decisionsAsignaler($maintenant);
        foreach ($decisions as $decision) {
            $this->notifier->decisionEnRetard($decision);
            $decision->signalerRetard($maintenant);
        }
        $this->em->flush();

        return \count($decisions);
    }
}
