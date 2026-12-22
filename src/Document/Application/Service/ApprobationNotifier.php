<?php

namespace App\Document\Application\Service;

use App\Document\Domain\Entity\Attestation;
use App\Document\Domain\Entity\BonCommande;
use App\Notification\Application\Service\Notifier;
use App\Notification\Domain\Enum\RubriqueNotification;
use App\Security\Application\Service\DestinatairesService;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\RoleCode;

/**
 * Qui prévenir à chaque étape d'une attestation ou d'un bon de commande.
 */
class ApprobationNotifier
{
    public function __construct(private readonly Notifier $notifier, private readonly DestinatairesService $roles)
    {
    }

    public function pourEtape(Attestation|BonCommande $p, string $action, Utilisateur $acteur, ?string $motif): void
    {
        $nom = $p instanceof Attestation ? 'Attestation' : 'Bon de commande';
        $suffixe = $motif ? ' : ' . $motif : '';
        match ($action) {
            'soumettre_visa' => $this->prevenir($p, $this->roles->pourRoles([$p instanceof BonCommande ? RoleCode::DAF : RoleCode::DIRECTEUR]), $nom . ($p instanceof BonCommande ? ' à viser' : ' à signer'), $acteur),
            'viser' => $this->prevenir($p, $this->roles->pourRoles([RoleCode::DIRECTEUR]), $nom . ' à signer', $acteur),
            'signer' => $this->prevenir($p, [$p->getCreateur()], $nom . ' signé(e)', $acteur),
            'rejeter' => $this->prevenir($p, [$p->getCreateur()], $nom . ' rejeté(e)' . $suffixe, $acteur, true),
            default => null,
        };
    }

    /**
     * @param iterable<Utilisateur|null> $destinataires
     */
    private function prevenir(Attestation|BonCommande $p, iterable $destinataires, string $titre, Utilisateur $acteur, bool $urgente = false): void
    {
        $this->notifier->envoyer($destinataires, RubriqueNotification::DOCUMENT, $titre, $p->getReference(), '/parapheur', $urgente, [$acteur]);
        $this->notifier->flush();
    }
}
