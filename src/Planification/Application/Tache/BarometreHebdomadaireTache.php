<?php

namespace App\Planification\Application\Tache;

use App\Notification\Application\Service\Notifier;
use App\Notification\Domain\Enum\RubriqueNotification;
use App\Planification\Domain\Model\IndicateurBarometre;
use App\Planification\Domain\Model\TacheAutomatique;
use App\Security\Application\Service\DestinatairesService;
use App\Security\Domain\Enum\RoleCode;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * État des délais, des missions, des rapports et des décisions, adressé chaque lundi au Directeur et au contrôleur.
 */
final class BarometreHebdomadaireTache implements TacheAutomatique
{
    /**
     * @param iterable<IndicateurBarometre> $indicateurs
     */
    public function __construct(
        #[AutowireIterator('app.barometre')] private readonly iterable $indicateurs,
        private readonly DestinatairesService $roles,
        private readonly Notifier $notifier,
    ) {
    }

    public function code(): string
    {
        return 'barometre_hebdomadaire';
    }

    public function libelle(): string
    {
        return 'Baromètre hebdomadaire';
    }

    public function frequence(): string
    {
        return '0 7 * * 1';
    }

    public function executer(): int
    {
        $lignes = [];
        foreach ($this->indicateurs as $indicateur) {
            $lignes[] = $indicateur->ligne();
        }

        $destinataires = $this->roles->pourRoles([RoleCode::DIRECTEUR, RoleCode::CONTROLEUR]);
        $this->notifier->envoyer($destinataires, RubriqueNotification::PILOTAGE, 'Baromètre de la semaine', implode("\n", $lignes), '/tableau-de-bord');
        $this->notifier->flush();

        return \count($destinataires);
    }
}
