<?php

namespace App\Courrier\Application\Tache;

use App\Courrier\Domain\Repository\CourrierRepositoryInterface;
use App\Notification\Application\Service\Notifier;
use App\Notification\Domain\Enum\RubriqueNotification;
use App\Parametrage\Application\Service\EcheanceService;
use App\Planification\Domain\Model\TacheAutomatique;
use App\Security\Application\Service\DestinatairesService;
use App\Security\Domain\Enum\RoleCode;

/**
 * Signale au contrôleur les courriers en retard au-delà du seuil d'escalade (48 h), une seule fois par courrier.
 */
final class EscaladeControleInterneTache implements TacheAutomatique
{
    public function __construct(
        private readonly CourrierRepositoryInterface $courriers,
        private readonly EcheanceService $echeances,
        private readonly DestinatairesService $roles,
        private readonly Notifier $notifier,
    ) {
    }

    public function code(): string
    {
        return 'escalade_controle_interne';
    }

    public function libelle(): string
    {
        return 'Escalade au contrôle interne';
    }

    public function frequence(): string
    {
        return '0 8 * * *';
    }

    public function executer(): int
    {
        $controleurs = $this->roles->pourRoles([RoleCode::CONTROLEUR]);
        $escalades = 0;

        foreach ($this->courriers->findAvecEcheanceEnCours() as $courrier) {
            $etat = $this->echeances->evaluer($courrier->getEcheance(), $courrier->getDelaiJours(), false);
            if (!$etat->escalade || $courrier->getEscaladeAt() !== null) {
                continue;
            }

            $courrier->escalader();
            ++$escalades;
            $this->notifier->envoyer(
                $controleurs, RubriqueNotification::ESCALADE, 'Courrier escaladé',
                sprintf('%s — %s : %s', $courrier->getReference(), $courrier->getObjet(), $etat->libelle), '/courriers/' . $courrier->getId(), true,
            );
        }
        $this->notifier->flush();

        return $escalades;
    }
}
