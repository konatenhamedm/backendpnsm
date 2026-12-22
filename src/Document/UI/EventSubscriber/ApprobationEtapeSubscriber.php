<?php

namespace App\Document\UI\EventSubscriber;

use App\Circuit\Domain\Event\EtapeFranchie;
use App\Document\Application\Service\ApprobationNotifier;
use App\Document\Domain\Entity\Attestation;
use App\Document\Domain\Entity\BonCommande;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class ApprobationEtapeSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly ApprobationNotifier $notifier)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [EtapeFranchie::class => 'onEtape'];
    }

    public function onEtape(EtapeFranchie $evenement): void
    {
        if (($evenement->sujet instanceof Attestation || $evenement->sujet instanceof BonCommande) && $evenement->acteur !== null) {
            $this->notifier->pourEtape($evenement->sujet, $evenement->transition->action, $evenement->acteur, $evenement->motif);
        }
    }
}
