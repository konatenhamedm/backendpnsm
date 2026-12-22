<?php

namespace App\Presence\UI\EventSubscriber;

use App\Circuit\Domain\Event\EtapeFranchie;
use App\Presence\Application\Service\AbsenceNotifier;
use App\Presence\Domain\Entity\Absence;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class AbsenceEtapeSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly AbsenceNotifier $notifier)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [EtapeFranchie::class => 'onEtape'];
    }

    public function onEtape(EtapeFranchie $evenement): void
    {
        if ($evenement->sujet instanceof Absence && $evenement->acteur !== null) {
            $this->notifier->pourEtape($evenement->sujet, $evenement->transition->action, $evenement->acteur, $evenement->motif);
        }
    }
}
