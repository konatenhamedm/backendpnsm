<?php

namespace App\Mission\Application\Tache;

use App\Mission\Domain\Entity\Mission;
use App\Mission\Domain\Enum\StatutMission;
use App\Mission\Domain\Repository\MissionRepositoryInterface;
use App\Notification\Application\Service\Notifier;
use App\Notification\Domain\Enum\RubriqueNotification;
use App\Parametrage\Application\Service\EcheanceService;
use App\Parametrage\Application\Service\EtatEcheance;
use App\Parametrage\Application\Service\ParametreCle;
use App\Parametrage\Application\Service\ParametreService;
use App\Planification\Domain\Model\TacheAutomatique;

/**
 * Rappelle au chef de mission les rapports à rendre (échéance proche), puis les signale en retard,
 * au responsable de pôle aussi, une seule fois.
 */
final class RapportsMissionTache implements TacheAutomatique
{
    public function __construct(
        private readonly MissionRepositoryInterface $missions,
        private readonly EcheanceService $echeances,
        private readonly ParametreService $parametres,
        private readonly Notifier $notifier,
    ) {
    }

    public function code(): string
    {
        return 'rapports_mission';
    }

    public function libelle(): string
    {
        return 'Rapports de mission à rendre et en retard';
    }

    public function frequence(): string
    {
        return '0 8 * * *';
    }

    public function executer(): int
    {
        $delai = $this->parametres->getInt(ParametreCle::DELAI_RAPPORT_MISSION);
        $rappels = 0;

        foreach ($this->missions->findParStatuts([StatutMission::TERMINEE]) as $mission) {
            if ($mission->getRapportDeposeAt() !== null) {
                continue;
            }
            $etat = $this->echeances->evaluer($mission->getRapportEcheance(), $delai, false);
            if (!\in_array($etat->couleur, [EtatEcheance::ORANGE, EtatEcheance::ROUGE], true)) {
                continue;
            }

            ++$rappels;
            $enRetard = $etat->couleur === EtatEcheance::ROUGE;
            $destinataires = array_filter([$mission->getChef()?->getAgent()->getCompte()]);
            if ($enRetard && $mission->getRetardSignaleAt() === null) {
                $destinataires[] = $mission->getUnite()->getResponsable()?->getCompte();
            }
            $this->notifier->envoyer(
                array_filter($destinataires), RubriqueNotification::MISSION, $enRetard ? 'Rapport de mission en retard' : 'Rapport de mission à rendre',
                $this->message($mission, $etat->libelle), '/missions/' . $mission->getId(), $enRetard,
            );
            $enRetard && $mission->signalerRetard();
            $this->missions->save($mission);
        }
        $this->notifier->flush();

        return $rappels;
    }

    private function message(Mission $mission, string $libelle): string
    {
        return sprintf('%s — %s (%s)', $mission->getReference(), $mission->getObjet(), $libelle);
    }
}
