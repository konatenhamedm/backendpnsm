<?php

namespace App\Notification\Application\Tache;

use App\Notification\Application\Service\Notifier;
use App\Notification\Domain\Repository\NotificationRepositoryInterface;
use App\Planification\Domain\Model\TacheAutomatique;

/**
 * Envoie à 17 h un seul e-mail aux comptes qui ont choisi le récapitulatif plutôt qu'une alerte à chaque notification.
 */
final class RecapitulatifQuotidienTache implements TacheAutomatique
{
    public function __construct(
        private readonly NotificationRepositoryInterface $notifications,
        private readonly Notifier $notifier,
    ) {
    }

    public function code(): string
    {
        return 'recapitulatif_quotidien';
    }

    public function libelle(): string
    {
        return 'Récapitulatif quotidien';
    }

    public function frequence(): string
    {
        return '0 17 * * *';
    }

    public function executer(): int
    {
        $parCompte = [];
        foreach ($this->notifications->findARecapituler() as $notification) {
            $parCompte[$notification->getDestinataire()->getId()][] = $notification;
        }

        foreach ($parCompte as $notifications) {
            $lignes = array_map(static fn ($n) => '- ' . $n->getTitre() . ' : ' . $n->getMessage(), $notifications);
            $envoye = $this->notifier->envoyerEmail($notifications[0]->getDestinataire(), 'Votre récapitulatif du jour', implode("\n", $lignes));
            foreach ($envoye ? $notifications : [] as $notification) {
                $notification->marquerEnvoyee();
            }
        }
        $this->notifier->flush();

        return \count($parCompte);
    }
}
