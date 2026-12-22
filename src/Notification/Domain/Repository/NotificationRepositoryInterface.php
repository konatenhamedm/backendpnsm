<?php

namespace App\Notification\Domain\Repository;

use App\Notification\Domain\Entity\Notification;
use App\Notification\Domain\Entity\PreferenceNotification;
use App\Notification\Domain\Enum\RubriqueNotification;
use App\Security\Domain\Entity\Utilisateur;
use Doctrine\ORM\Tools\Pagination\Paginator;

interface NotificationRepositoryInterface
{
    /**
     * @throws \App\Shared\Domain\Exception\NotFoundException
     */
    public function getDe(int $id, Utilisateur $destinataire): Notification;

    /**
     * @param string $filtre toutes | non_lues | urgentes
     */
    public function search(Utilisateur $destinataire, string $filtre, ?RubriqueNotification $rubrique, int $offset, int $limit): Paginator;

    public function compterNonLues(Utilisateur $destinataire): int;

    public function marquerToutesLues(Utilisateur $destinataire): int;

    /**
     * Notifications des comptes en mode récapitulatif, pas encore envoyées par e-mail.
     *
     * @return list<Notification>
     */
    public function findARecapituler(): array;

    public function findPreference(Utilisateur $utilisateur): ?PreferenceNotification;

    /** Prépare l'enregistrement ; l'écriture se fait au prochain flush. */
    public function add(object $entite): void;

    public function flush(): void;
}
