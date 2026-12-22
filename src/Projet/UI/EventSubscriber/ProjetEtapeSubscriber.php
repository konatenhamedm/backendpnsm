<?php

namespace App\Projet\UI\EventSubscriber;

use App\Circuit\Domain\Event\EtapeFranchie;
use App\Projet\Application\Service\ProjetNotifier;
use App\Projet\Domain\Entity\Projet;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class ProjetEtapeSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly ProjetNotifier $notifier)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [EtapeFranchie::class => 'onEtape'];
    }

    public function onEtape(EtapeFranchie $evenement): void
    {
        if ($evenement->sujet instanceof Projet && $evenement->acteur !== null) {
            $this->notifier->pourEtape($evenement->sujet, $evenement->transition->action, $evenement->acteur, $evenement->motif);
        }
    }
}
