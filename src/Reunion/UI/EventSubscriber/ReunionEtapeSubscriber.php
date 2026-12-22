<?php

namespace App\Reunion\UI\EventSubscriber;

use App\Circuit\Domain\Event\EtapeFranchie;
use App\Reunion\Application\Service\ReunionNotifier;
use App\Reunion\Domain\Entity\Reunion;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class ReunionEtapeSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly ReunionNotifier $notifier)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [EtapeFranchie::class => 'onEtape'];
    }

    public function onEtape(EtapeFranchie $evenement): void
    {
        if ($evenement->sujet instanceof Reunion && $evenement->acteur !== null) {
            $this->notifier->pourEtape($evenement->sujet, $evenement->transition->action, $evenement->acteur, $evenement->motif);
        }
    }
}
