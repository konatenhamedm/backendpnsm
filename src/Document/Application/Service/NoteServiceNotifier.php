<?php

namespace App\Document\Application\Service;

use App\Document\Domain\Entity\AccuseNote;
use App\Document\Domain\Entity\NoteService;
use App\Notification\Application\Service\Notifier;
use App\Notification\Domain\Enum\RubriqueNotification;
use App\Security\Application\Service\DestinatairesService;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\RoleCode;

/**
 * Qui prévenir à chaque étape d'une note de service.
 */
class NoteServiceNotifier
{
    public function __construct(private readonly Notifier $notifier, private readonly DestinatairesService $roles)
    {
    }

    public function pourEtape(NoteService $n, string $action, Utilisateur $acteur, ?string $motif): void
    {
        $lecteurs = array_map(static fn (AccuseNote $a) => $a->getUtilisateur(), $n->getAccuses()->toArray());
        $suffixe = $motif ? ' : ' . $motif : '';
        match ($action) {
            'soumettre_visa' => $this->prevenir($n, $this->roles->pourRoles([RoleCode::DIRECTEUR]), 'Note de service à signer', $acteur),
            'signer' => $this->prevenir($n, array_filter([$n->getCreateur(), ...$this->roles->pourRoles([RoleCode::SECR_CENTRAL])]), 'Note de service signée : à publier', $acteur),
            'rejeter' => $this->prevenir($n, [$n->getCreateur()], 'Note de service rejetée' . $suffixe, $acteur, true),
            'publier' => $this->prevenir($n, $lecteurs, 'Nouvelle note de service : ' . $n->getTitre(), $acteur, true),
            'abroger' => $this->prevenir($n, $lecteurs, 'Note de service abrogée' . $suffixe, $acteur),
            default => null,
        };
    }

    /**
     * @param iterable<Utilisateur|null> $destinataires
     */
    private function prevenir(NoteService $n, iterable $destinataires, string $titre, Utilisateur $acteur, bool $urgente = false): void
    {
        $this->notifier->envoyer($destinataires, RubriqueNotification::DOCUMENT, $titre, $n->getReference() . ' — ' . $n->getTitre(), '/documents?onglet=notes&id=' . $n->getId(), $urgente, [$acteur]);
        $this->notifier->flush();
    }
}
