<?php

namespace App\Rapport\Application\Tache;

use App\Notification\Application\Service\Notifier;
use App\Notification\Domain\Enum\RubriqueNotification;
use App\Parametrage\Application\Service\EtatEcheance;
use App\Planification\Domain\Model\TacheAutomatique;
use App\Rapport\Application\Service\RapportPresenter;
use App\Rapport\Domain\Repository\RapportRepositoryInterface;

/**
 * Rappelle au rédacteur les rapports d'activité à rendre (échéance proche), puis les signale en retard,
 * au responsable de pôle aussi, une seule fois.
 */
final class RapportsActiviteTache implements TacheAutomatique
{
    public function __construct(
        private readonly RapportRepositoryInterface $rapports,
        private readonly RapportPresenter $presenter,
        private readonly Notifier $notifier,
    ) {
    }

    public function code(): string
    {
        return 'rapports_activite';
    }

    public function libelle(): string
    {
        return 'Rapports d\'activité à rendre et en retard';
    }

    public function frequence(): string
    {
        return '0 8 * * *';
    }

    public function executer(): int
    {
        $rappels = 0;
        foreach ($this->rapports->findNonRendus() as $rapport) {
            $etat = $this->presenter->etat($rapport);
            if (!\in_array($etat->couleur, [EtatEcheance::ORANGE, EtatEcheance::ROUGE], true)) {
                continue;
            }

            ++$rappels;
            $enRetard = $etat->couleur === EtatEcheance::ROUGE;
            $destinataires = [$rapport->getRedacteur()];
            if ($enRetard && $rapport->getRetardSignaleAt() === null) {
                $destinataires[] = $rapport->getUnite()->getResponsable()?->getCompte();
            }
            $this->notifier->envoyer(
                array_filter($destinataires), RubriqueNotification::RAPPORT, $enRetard ? 'Rapport en retard' : 'Rapport à rendre',
                sprintf('%s — %s (%s)', $rapport->getReference(), $rapport->getTitre(), $etat->libelle), '/rapports/' . $rapport->getId(), $enRetard,
            );
            $enRetard && $rapport->signalerRetard(new \DateTimeImmutable());
            $this->rapports->save($rapport);
        }
        $this->notifier->flush();

        return $rappels;
    }
}
