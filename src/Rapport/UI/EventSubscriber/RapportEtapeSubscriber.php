<?php

namespace App\Rapport\UI\EventSubscriber;

use App\Circuit\Domain\Event\EtapeFranchie;
use App\Rapport\Application\Service\RapportNotifier;
use App\Rapport\Domain\Entity\Rapport;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class RapportEtapeSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly RapportNotifier $notifier)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [EtapeFranchie::class => 'onEtape'];
    }

    public function onEtape(EtapeFranchie $evenement): void
    {
        if ($evenement->sujet instanceof Rapport && $evenement->acteur !== null) {
            $this->notifier->pourEtape($evenement->sujet, $evenement->transition->action, $evenement->acteur, $evenement->motif);
        }
    }
}
