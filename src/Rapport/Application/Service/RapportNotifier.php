<?php

namespace App\Rapport\Application\Service;

use App\Notification\Application\Service\Notifier;
use App\Notification\Domain\Enum\RubriqueNotification;
use App\Rapport\Domain\Entity\Rapport;
use App\Security\Application\Service\DestinatairesService;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\RoleCode;

/**
 * Qui prévenir à chaque étape d'un rapport.
 */
class RapportNotifier
{
    public function __construct(private readonly Notifier $notifier, private readonly DestinatairesService $roles)
    {
    }

    public function pourEtape(Rapport $r, string $action, Utilisateur $acteur, ?string $motif): void
    {
        $suffixe = $motif ? ' : ' . $motif : '';
        $responsable = array_filter([$r->getUnite()->getResponsable()?->getCompte()]);
        $redacteur = [$r->getRedacteur()];

        match ($action) {
            'soumettre' => $this->prevenir($r, [...$responsable, ...$this->roles->pourRoles([RoleCode::ADJOINT])], 'Rapport à valider', $acteur),
            'valider_pole' => $this->prevenir($r, $this->roles->pourRoles([RoleCode::SUIVI_EVAL]), 'Rapport à consolider', $acteur),
            'consolider' => $this->prevenir($r, $this->roles->pourRoles([RoleCode::CONTROLEUR]), 'Rapport à contrôler', $acteur),
            'controler' => $this->prevenir($r, $this->roles->pourRoles([RoleCode::DIRECTEUR]), 'Rapport à valider', $acteur),
            'valider' => $this->prevenir($r, [...$redacteur, ...$this->roles->pourRoles([RoleCode::ARCHIVISTE, RoleCode::SUIVI_EVAL])], 'Rapport validé', $acteur),
            'archiver' => $this->prevenir($r, $redacteur, 'Rapport archivé', $acteur),
            'renvoyer', 'renvoyer_au_pole', 'rejeter_vers_brouillon' => $this->prevenir($r, [...$redacteur, ...$responsable], 'Rapport renvoyé' . $suffixe, $acteur, true),
            'rejeter_vers_pole', 'rejeter_vers_consolide' => $this->prevenir($r, $this->roles->pourRoles([RoleCode::SUIVI_EVAL]), 'Rapport rejeté' . $suffixe, $acteur, true),
            default => null,
        };
    }

    /**
     * @param iterable<Utilisateur> $destinataires
     */
    private function prevenir(Rapport $r, iterable $destinataires, string $titre, Utilisateur $acteur, bool $urgente = false): void
    {
        $this->notifier->envoyer($destinataires, RubriqueNotification::RAPPORT, $titre, sprintf('%s — %s', $r->getReference(), $r->getTitre()), '/rapports/' . $r->getId(), $urgente, [$acteur]);
    }
}
