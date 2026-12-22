<?php

namespace App\Personnel\Application\Tache;

use App\Notification\Application\Service\Notifier;
use App\Notification\Domain\Enum\RubriqueNotification;
use App\Personnel\Domain\Repository\StageRepositoryInterface;
use App\Planification\Domain\Model\TacheAutomatique;
use App\Security\Application\Service\DestinatairesService;
use App\Security\Domain\Enum\RoleCode;
use App\Security\Domain\Repository\UtilisateurRepositoryInterface;

/**
 * Chaque nuit, clôture les stages arrivés à terme et désactive le compte du stagiaire ; prévient l'encadrant et les RH.
 */
final class FinDeStageTache implements TacheAutomatique
{
    public function __construct(
        private readonly StageRepositoryInterface $stages,
        private readonly UtilisateurRepositoryInterface $comptes,
        private readonly DestinatairesService $roles,
        private readonly Notifier $notifier,
    ) {
    }

    public function code(): string
    {
        return 'fin_de_stage';
    }

    public function libelle(): string
    {
        return 'Clôture des stages terminés';
    }

    public function frequence(): string
    {
        return '30 0 * * *';
    }

    public function executer(): int
    {
        $clos = 0;
        foreach ($this->stages->findATerme(new \DateTimeImmutable('today')) as $stage) {
            $stage->cloturer();
            $this->stages->save($stage);
            $stage->getCompte() === null || $this->comptes->save($stage->getCompte());
            $destinataires = [...$this->roles->pourRoles([RoleCode::RH]), ...array_filter([$stage->getEncadrant()->getCompte()])];
            $this->notifier->envoyer($destinataires, RubriqueNotification::RH, 'Stage terminé',
                sprintf('Le stage de %s %s est clos et son compte désactivé%s.', $stage->getPrenoms(), $stage->getNom(), $stage->getRapport() ? '' : ' (rapport de stage non déposé)'), '/personnel', $stage->getRapport() === null);
            ++$clos;
        }
        $this->notifier->flush();

        return $clos;
    }
}
