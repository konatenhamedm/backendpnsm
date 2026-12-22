<?php

namespace App\Courrier\Application\Service;

use App\Courrier\Domain\Entity\Courrier;
use App\Courrier\Domain\Enum\PrioriteCourrier;
use App\Courrier\Domain\Enum\SensCourrier;
use App\Notification\Application\Service\Notifier;
use App\Notification\Domain\Enum\RubriqueNotification;
use App\Security\Application\Service\DestinatairesService;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\RoleCode;

/**
 * Qui prévenir à chaque étape d'un courrier : « à imputer », « à signer », « rejeté », « signé »…
 */
class CourrierNotifier
{
    public function __construct(
        private readonly Notifier $notifier,
        private readonly DestinatairesService $roles,
        private readonly CourrierDestinataires $destinataires,
    ) {
    }

    public function pourEtape(Courrier $courrier, string $action, Utilisateur $acteur, ?string $motif): void
    {
        $depart = $courrier->getSens() === SensCourrier::DEPART;
        $redacteur = [$courrier->getCreateur(), ...$this->destinataires->imputes($courrier, true)];

        match ($action) {
            'transmettre' => $this->prevenir($courrier, $this->roles->pourRoles([RoleCode::SECR_CENTRAL, RoleCode::DIRECTEUR]), 'Courrier à imputer', $acteur),
            'soumettre_visa' => $this->prevenir($courrier, $depart
                ? [...$this->roles->pourRoles([RoleCode::ADJOINT]), ...array_filter([$courrier->getUniteEmettrice()?->getResponsable()?->getCompte()])]
                : $this->roles->pourRoles([RoleCode::DIRECTEUR]), $depart ? 'Courrier départ à viser' : 'Réponse à signer', $acteur),
            'viser' => $this->prevenir($courrier, $this->roles->pourRoles([RoleCode::DIRECTEUR]), 'Courrier départ à signer', $acteur),
            'signer' => $this->prevenir($courrier, $redacteur, 'Courrier signé', $acteur),
            'rejeter' => $this->prevenir($courrier, $redacteur, 'Courrier rejeté' . ($motif ? ' : ' . $motif : ''), $acteur, true),
            'annuler' => $this->prevenir($courrier, $redacteur, 'Courrier annulé' . ($motif ? ' : ' . $motif : ''), $acteur),
            default => null,
        };
    }

    public function pourImputation(Courrier $courrier, Utilisateur $acteur, bool $piloteSeulement = false): void
    {
        $this->prevenir($courrier, $this->destinataires->imputes($courrier, $piloteSeulement), 'Courrier imputé', $acteur);
    }

    /**
     * @param iterable<Utilisateur> $destinataires
     */
    private function prevenir(Courrier $courrier, iterable $destinataires, string $titre, Utilisateur $acteur, bool $urgente = false): void
    {
        $this->notifier->envoyer(
            $destinataires,
            RubriqueNotification::COURRIER,
            $titre,
            sprintf('%s — %s', $courrier->getReference(), $courrier->getObjet()),
            '/courriers/' . $courrier->getId(),
            $urgente || $courrier->getPriorite() === PrioriteCourrier::TRES_URGENTE,
            [$acteur],
        );
    }
}
