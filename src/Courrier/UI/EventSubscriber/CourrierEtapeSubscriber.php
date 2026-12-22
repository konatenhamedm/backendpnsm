<?php

namespace App\Courrier\UI\EventSubscriber;

use App\Circuit\Domain\Event\EtapeFranchie;
use App\Courrier\Application\Service\CourrierNotifier;
use App\Courrier\Domain\Entity\Courrier;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * À chaque étape franchie d'un courrier, prévient les personnes concernées (l'imputation, qui se fait
 * après le changement d'étape, est notifiée par son use case).
 */
final class CourrierEtapeSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly CourrierNotifier $notifier)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [EtapeFranchie::class => 'onEtape'];
    }

    public function onEtape(EtapeFranchie $evenement): void
    {
        if ($evenement->sujet instanceof Courrier && $evenement->acteur !== null && $evenement->transition->action !== 'imputer') {
            $this->notifier->pourEtape($evenement->sujet, $evenement->transition->action, $evenement->acteur, $evenement->motif);
        }
    }
}
