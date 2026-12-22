<?php

namespace App\Projet\Application\Service;

use App\Notification\Application\Service\Notifier;
use App\Notification\Domain\Enum\RubriqueNotification;
use App\Projet\Domain\Entity\Jalon;
use App\Projet\Domain\Entity\Projet;
use App\Projet\Domain\Entity\ProjetMembre;
use App\Security\Domain\Entity\Utilisateur;

/**
 * Qui prévenir quand un projet change d'état ou qu'un jalon est confié.
 */
class ProjetNotifier
{
    public function __construct(private readonly Notifier $notifier)
    {
    }

    public function pourEtape(Projet $p, string $action, Utilisateur $acteur, ?string $motif): void
    {
        $titre = match ($action) {
            'demarrer' => 'Projet démarré',
            'suspendre' => 'Projet suspendu' . ($motif ? ' : ' . $motif : ''),
            'reprendre' => 'Projet repris',
            'cloturer' => 'Projet clôturé',
            default => null,
        };
        if ($titre !== null) {
            $comptes = [$p->getResponsable()->getCompte(), ...$p->getMembres()->map(static fn (ProjetMembre $m) => $m->getAgent()->getCompte())->toArray()];
            $this->notifier->envoyer(array_unique(array_filter($comptes), SORT_REGULAR), RubriqueNotification::PROJET, $titre, sprintf('%s — %s', $p->getReference(), $p->getTitre()), '/projets/' . $p->getId(), false, [$acteur]);
        }
    }

    public function jalonConfie(Projet $p, Jalon $jalon, Utilisateur $acteur): void
    {
        $this->notifier->envoyer(
            array_filter([$jalon->getResponsable()?->getCompte()]), RubriqueNotification::PROJET, 'Jalon confié : ' . $jalon->getLibelle(),
            sprintf('%s — échéance %s', $p->getReference(), $jalon->getEcheance()->format('d/m/Y')), '/projets/' . $p->getId(), false, [$acteur],
        );
    }
}
