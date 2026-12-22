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
 * Relance chaque matin les personnes imputées sur les courriers passés à l'orange.
 */
final class RelancesEcheanceTache implements TacheAutomatique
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
        return 'relances_echeance';
    }

    public function libelle(): string
    {
        return 'Relances d\'échéance';
    }

    public function frequence(): string
    {
        return '0 8 * * *';
    }

    public function executer(): int
    {
        $relances = 0;
        foreach ($this->courriers->findAvecEcheanceEnCours() as $courrier) {
            $etat = $this->echeances->evaluer($courrier->getEcheance(), $courrier->getDelaiJours(), false);
            if ($etat->couleur !== EtatEcheance::ORANGE) {
                continue;
            }

            ++$relances;
            $this->notifier->envoyer(
                $this->destinataires->imputes($courrier), RubriqueNotification::DELAI, 'Échéance proche',
                sprintf('%s — %s (%s)', $courrier->getReference(), $courrier->getObjet(), $etat->libelle), '/courriers/' . $courrier->getId(),
            );
        }
        $this->notifier->flush();

        return $relances;
    }
}
