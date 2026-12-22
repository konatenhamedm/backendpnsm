<?php

namespace App\Notification\Application\UseCase;

use App\Notification\Application\DTO\NotificationResponse;
use App\Notification\Domain\Entity\PreferenceNotification;
use App\Notification\Domain\Enum\ModeNotification;
use App\Notification\Domain\Enum\RubriqueNotification;
use App\Notification\Domain\Repository\NotificationRepositoryInterface;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Application\Service\Page;
use App\Shared\Application\Service\PageRequest;

/**
 * Centre de notifications du compte connecté : liste, compteur de la cloche, lecture, préférence d'envoi.
 */
class NotificationUseCase
{
    public function __construct(private readonly NotificationRepositoryInterface $notifications)
    {
    }

    public function lister(Utilisateur $acteur, PageRequest $pagination, string $filtre, ?RubriqueNotification $rubrique): Page
    {
        return Page::fromPaginator(
            $this->notifications->search($acteur, $filtre, $rubrique, $pagination->offset(), $pagination->limit),
            $pagination->page,
            $pagination->limit,
            NotificationResponse::from(...),
        );
    }

    public function nonLues(Utilisateur $acteur): int
    {
        return $this->notifications->compterNonLues($acteur);
    }

    public function lire(int $id, Utilisateur $acteur): NotificationResponse
    {
        $notification = $this->notifications->getDe($id, $acteur);
        $notification->marquerLue();
        $this->notifications->flush();

        return NotificationResponse::from($notification);
    }

    public function toutLire(Utilisateur $acteur): int
    {
        return $this->notifications->marquerToutesLues($acteur);
    }

    public function mode(Utilisateur $acteur): ModeNotification
    {
        return $this->notifications->findPreference($acteur)?->getMode() ?? ModeNotification::IMMEDIAT;
    }

    public function changerMode(Utilisateur $acteur, ModeNotification $mode): ModeNotification
    {
        $preference = $this->notifications->findPreference($acteur);
        if ($preference === null) {
            $this->notifications->add(new PreferenceNotification($acteur, $mode));
        } else {
            $preference->changer($mode);
        }
        $this->notifications->flush();

        return $mode;
    }
}
