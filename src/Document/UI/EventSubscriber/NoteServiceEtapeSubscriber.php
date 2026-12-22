<?php

namespace App\Document\UI\EventSubscriber;

use App\Circuit\Domain\Event\EtapeFranchie;
use App\Document\Application\Service\NoteServiceNotifier;
use App\Document\Domain\Entity\NoteService;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class NoteServiceEtapeSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly NoteServiceNotifier $notifier)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [EtapeFranchie::class => 'onEtape'];
    }

    public function onEtape(EtapeFranchie $evenement): void
    {
        if ($evenement->sujet instanceof NoteService && $evenement->acteur !== null) {
            $this->notifier->pourEtape($evenement->sujet, $evenement->transition->action, $evenement->acteur, $evenement->motif);
        }
    }
}
