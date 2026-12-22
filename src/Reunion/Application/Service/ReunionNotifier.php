<?php

namespace App\Reunion\Application\Service;

use App\Notification\Application\Service\Notifier;
use App\Notification\Domain\Enum\RubriqueNotification;
use App\Reunion\Domain\Entity\Decision;
use App\Reunion\Domain\Entity\Reunion;
use App\Reunion\Domain\Entity\ReunionParticipant;
use App\Security\Application\Service\DestinatairesService;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\RoleCode;

/**
 * Qui prévenir à chaque étape d'une réunion.
 */
class ReunionNotifier
{
    public function __construct(private readonly Notifier $notifier, private readonly DestinatairesService $roles)
    {
    }

    public function pourEtape(Reunion $r, string $action, Utilisateur $acteur, ?string $motif): void
    {
        $suffixe = $motif ? ' : ' . $motif : '';
        match ($action) {
            'convoquer' => $this->prevenir($r, $this->participants($r), 'Convocation : ' . $r->getTitre(), $acteur, true),
            'modifier' => $this->prevenir($r, $this->participants($r), 'Réunion modifiée : ' . $r->getTitre(), $acteur, true),
            'annuler' => $this->prevenir($r, $this->participants($r), 'Réunion annulée' . $suffixe, $acteur),
            'deposer_cr' => $this->prevenir($r, $this->roles->pourRoles([RoleCode::DIRECTEUR]), 'Compte rendu à valider', $acteur),
            'renvoyer_cr' => $this->prevenir($r, [$r->getOrganisateur()], 'Compte rendu renvoyé' . $suffixe, $acteur, true),
            'valider_cr' => $this->prevenir($r, [...$this->participants($r), $r->getOrganisateur()], 'Compte rendu validé : ' . $r->getTitre(), $acteur),
            default => null,
        };
    }

    public function decisionAssignee(Decision $d, Utilisateur $acteur): void
    {
        $this->prevenir($d->getReunion(), array_filter([$d->getResponsable()->getCompte()]), 'Décision à exécuter avant le ' . $d->getEcheance()->format('d/m/Y'), $acteur);
    }

    public function decisionEnRetard(Decision $d): void
    {
        $r = $d->getReunion();
        $this->notifier->envoyer(
            array_filter([$d->getResponsable()->getCompte(), $r->getOrganisateur()]), RubriqueNotification::REUNION, 'Décision en retard',
            sprintf('%s — %s (échéance %s)', $r->getReference(), $d->getLibelle(), $d->getEcheance()->format('d/m/Y')), '/reunions/' . $r->getId(), true,
        );
    }

    /**
     * @return list<Utilisateur>
     */
    private function participants(Reunion $r): array
    {
        return array_values(array_filter($r->getParticipants()->map(static fn (ReunionParticipant $p) => $p->getAgent()->getCompte())->toArray()));
    }

    /**
     * @param iterable<Utilisateur> $destinataires
     */
    private function prevenir(Reunion $r, iterable $destinataires, string $titre, Utilisateur $acteur, bool $urgente = false): void
    {
        $this->notifier->envoyer(
            $destinataires, RubriqueNotification::REUNION, $titre,
            sprintf('%s — %s, le %s à %s (%s)', $r->getReference(), $r->getTitre(), $r->getDebutAt()->format('d/m/Y'), $r->getDebutAt()->format('H:i'), $r->getLieu()),
            '/reunions/' . $r->getId(), $urgente, [$acteur],
        );
    }
}
