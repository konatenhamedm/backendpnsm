<?php

namespace App\Courrier\Application\Tache;

use App\Courrier\Application\Service\CourrierDestinataires;
use App\Courrier\Domain\Repository\CourrierRepositoryInterface;
use App\Notification\Application\Service\Notifier;
use App\Notification\Domain\Enum\RubriqueNotification;
use App\Parametrage\Application\Service\EcheanceService;
use App\Parametrage\Application\Service\EtatEcheance;
use App\Planification\Domain\Model\TacheAutomatique;

/**
 * Recalcule la couleur de chaque courrier en cours et signale ceux qui viennent de dépasser leur échéance.
 */
final class CouleursDelaisTache implements TacheAutomatique
{
    public function __construct(
        private readonly CourrierRepositoryInterface $courriers,
        private readonly EcheanceService $echeances,
        private readonly CourrierDestinataires $destinataires,
        private readonly Notifier $notifier,
    ) {
    }

    public function code(): string
    {
        return 'couleurs_delais';
    }

    public function libelle(): string
    {
        return 'Couleurs de délai et retards';
    }

    public function frequence(): string
    {
        return '0 * * * *';
    }

    public function executer(): int
    {
        $nouveauxRetards = 0;
        foreach ($this->courriers->findAvecEcheanceEnCours() as $courrier) {
            $etat = $this->echeances->evaluer($courrier->getEcheance(), $courrier->getDelaiJours(), false);
            if (!$courrier->suivreCouleur($etat->couleur) || $etat->couleur !== EtatEcheance::ROUGE) {
                continue;
            }

            ++$nouveauxRetards;
            $this->notifier->envoyer(
                $this->destinataires->imputes($courrier), RubriqueNotification::DELAI, 'Courrier en retard',
                sprintf('%s — %s (%s)', $courrier->getReference(), $courrier->getObjet(), $etat->libelle), '/courriers/' . $courrier->getId(), true,
            );
        }
        $this->notifier->flush();

        return $nouveauxRetards;
    }
}
