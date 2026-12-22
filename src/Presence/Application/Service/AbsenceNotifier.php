<?php

namespace App\Presence\Application\Service;

use App\Notification\Application\Service\Notifier;
use App\Notification\Domain\Enum\RubriqueNotification;
use App\Presence\Domain\Entity\Absence;
use App\Security\Application\Service\DestinatairesService;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\RoleCode;

/**
 * Qui prévenir à chaque étape d'une demande d'absence.
 */
class AbsenceNotifier
{
    public function __construct(private readonly Notifier $notifier, private readonly DestinatairesService $roles)
    {
    }

    public function pourSoumission(Absence $a, Utilisateur $acteur): void
    {
        $responsable = array_filter([$a->getAgent()->getUnite()->getResponsable()?->getCompte()]);
        $this->prevenir($a, [...$responsable, ...$this->roles->pourRoles([RoleCode::ADJOINT])], 'Demande d\'absence à examiner', $acteur);
    }

    public function pourEtape(Absence $a, string $action, Utilisateur $acteur, ?string $motif): void
    {
        $suffixe = $motif ? ' : ' . $motif : '';
        match ($action) {
            'avis' => $this->prevenir($a, $this->roles->pourRoles([RoleCode::RH, RoleCode::SECR_CENTRAL]), 'Demande d\'absence à vérifier', $acteur),
            'verifier' => $this->prevenir($a, $this->roles->pourRoles([RoleCode::DIRECTEUR]), 'Demande d\'absence à décider', $acteur),
            'accorder' => $this->prevenir($a, [$a->getCreateur()], 'Absence accordée', $acteur, true),
            'refuser' => $this->prevenir($a, [$a->getCreateur()], 'Absence refusée' . $suffixe, $acteur, true),
            default => null,
        };
    }

    /**
     * @param iterable<Utilisateur> $destinataires
     */
    private function prevenir(Absence $a, iterable $destinataires, string $titre, Utilisateur $acteur, bool $urgente = false): void
    {
        $this->notifier->envoyer(
            $destinataires, RubriqueNotification::ABSENCE, $titre,
            sprintf('%s %s — du %s au %s', $a->getAgent()->getPrenoms(), $a->getAgent()->getNom(), $a->getDateDebut()->format('d/m/Y'), $a->getDateFin()->format('d/m/Y')),
            '/absences/' . $a->getId(), $urgente, [$acteur],
        );
    }
}
