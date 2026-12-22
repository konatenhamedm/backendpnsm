<?php

namespace App\Mission\UI\EventSubscriber;

use App\Circuit\Domain\Event\EtapeFranchie;
use App\Mission\Application\Service\MissionNotifier;
use App\Mission\Domain\Entity\Mission;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class MissionEtapeSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly MissionNotifier $notifier)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [EtapeFranchie::class => 'onEtape'];
    }

    public function onEtape(EtapeFranchie $evenement): void
    {
        if ($evenement->sujet instanceof Mission && $evenement->acteur !== null) {
            $this->notifier->pourEtape($evenement->sujet, $evenement->transition->action, $evenement->acteur, $evenement->motif);
        }
    }
}
