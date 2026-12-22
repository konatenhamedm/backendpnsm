<?php

namespace App\Mission\Application\Service;

use App\Mission\Domain\Entity\Mission;
use App\Notification\Application\Service\Notifier;
use App\Notification\Domain\Enum\RubriqueNotification;
use App\Security\Application\Service\DestinatairesService;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\RoleCode;

/**
 * Qui prévenir à chaque étape d'une mission.
 */
class MissionNotifier
{
    public function __construct(private readonly Notifier $notifier, private readonly DestinatairesService $roles)
    {
    }

    public function pourEtape(Mission $m, string $action, Utilisateur $acteur, ?string $motif): void
    {
        $responsable = array_filter([$m->getUnite()->getResponsable()?->getCompte()]);
        $equipe = $this->equipe($m);
        $suffixe = $motif ? ' : ' . $motif : '';

        match ($action) {
            'soumettre' => $this->prevenir($m, [...$responsable, ...$this->roles->pourRoles([RoleCode::ADJOINT])], 'Mission à valider', $acteur),
            'valider' => $this->prevenir($m, $this->roles->pourRoles([RoleCode::DIRECTEUR]), 'Ordre de mission à signer', $acteur),
            'signer' => $this->prevenir($m, $equipe, 'Ordre de mission signé', $acteur),
            'rejeter' => $this->prevenir($m, [$m->getCreateur()], 'Mission renvoyée' . $suffixe, $acteur, true),
            'annuler' => $this->prevenir($m, $equipe, 'Mission annulée' . $suffixe, $acteur),
            'renvoyer_rapport' => $this->prevenir($m, $equipe, 'Rapport renvoyé' . $suffixe, $acteur, true),
            'valider_rapport' => $this->prevenir($m, $equipe, 'Rapport validé, mission clôturée', $acteur),
            default => null,
        };
    }

    public function rapportDepose(Mission $m, Utilisateur $acteur): void
    {
        $this->prevenir($m, array_filter([$m->getUnite()->getResponsable()?->getCompte()]), 'Rapport de mission à valider', $acteur);
    }

    /**
     * @return list<Utilisateur>
     */
    public function equipe(Mission $m): array
    {
        $comptes = array_filter([$m->getCreateur(), ...array_map(static fn ($e) => $e->getAgent()->getCompte(), $m->getMembres()->toArray())]);

        return array_values(array_unique($comptes, SORT_REGULAR));
    }

    /**
     * @param iterable<Utilisateur> $destinataires
     */
    private function prevenir(Mission $m, iterable $destinataires, string $titre, Utilisateur $acteur, bool $urgente = false): void
    {
        $this->notifier->envoyer($destinataires, RubriqueNotification::MISSION, $titre, sprintf('%s — %s (%s)', $m->getReference(), $m->getObjet(), $m->getLieu()), '/missions/' . $m->getId(), $urgente, [$acteur]);
    }
}
