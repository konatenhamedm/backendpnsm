<?php

namespace App\Organisation\Application\Tache;

use App\Notification\Application\Service\Notifier;
use App\Notification\Domain\Enum\RubriqueNotification;
use App\Organisation\Domain\Repository\AgentRepositoryInterface;
use App\Parametrage\Application\Service\ParametreCle;
use App\Parametrage\Application\Service\ParametreService;
use App\Planification\Domain\Model\TacheAutomatique;
use App\Security\Application\Service\DestinatairesService;
use App\Security\Domain\Enum\RoleCode;

/**
 * Le 1er du mois, prévient les ressources humaines et la Direction des départs à la retraite
 * dans 3 ans, 1 an et 6 mois (mois de l'échéance).
 */
final class AlertesRetraiteTache implements TacheAutomatique
{
    private const ECHEANCES_MOIS = [36 => '3 ans', 12 => '1 an', 6 => '6 mois'];

    public function __construct(
        private readonly AgentRepositoryInterface $agents,
        private readonly ParametreService $parametres,
        private readonly DestinatairesService $roles,
        private readonly Notifier $notifier,
    ) {
    }

    public function code(): string
    {
        return 'alertes_retraite';
    }

    public function libelle(): string
    {
        return 'Alertes de départ à la retraite';
    }

    public function frequence(): string
    {
        return '0 8 1 * *';
    }

    public function executer(): int
    {
        $age = $this->parametres->getInt(ParametreCle::AGE_RETRAITE);
        $destinataires = $this->roles->pourRoles([RoleCode::RH, RoleCode::DIRECTEUR]);
        $alertes = 0;

        foreach (self::ECHEANCES_MOIS as $mois => $libelle) {
            $debut = new \DateTimeImmutable("first day of +$mois months midnight");
            // Retraite = naissance + âge légal : on cherche les naissances du mois correspondant.
            $naissanceDebut = $debut->modify("-$age years");
            foreach ($this->agents->findNesEntre($naissanceDebut, $naissanceDebut->modify('last day of this month')) as $agent) {
                ++$alertes;
                $this->notifier->envoyer(
                    $destinataires, RubriqueNotification::RH, 'Départ à la retraite dans ' . $libelle,
                    sprintf('%s %s (%s) part à la retraite le %s.', $agent->getPrenoms(), $agent->getNom(), $agent->getUnite()->getNom(), $agent->dateRetraite($age)->format('d/m/Y')),
                    '/personnel/' . $agent->getId(),
                );
            }
        }
        $this->notifier->flush();

        return $alertes;
    }
}
