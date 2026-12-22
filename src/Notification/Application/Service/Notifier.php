<?php

namespace App\Notification\Application\Service;

use App\Notification\Domain\Entity\Notification;
use App\Notification\Domain\Enum\ModeNotification;
use App\Notification\Domain\Enum\RubriqueNotification;
use App\Notification\Domain\Repository\NotificationRepositoryInterface;
use App\Parametrage\Application\Service\ParametreCle;
use App\Parametrage\Application\Service\ParametreService;
use App\Security\Domain\Entity\Utilisateur;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

/**
 * Crée les notifications et envoie les e-mails : tout de suite (mode immédiat ou urgence),
 * ou au récapitulatif de 17 h. Une panne d'e-mail n'empêche jamais l'action métier.
 * Les notifications s'écrivent avec le flush de l'appelant (ou flush()).
 */
class Notifier
{
    public function __construct(
        private readonly NotificationRepositoryInterface $notifications,
        private readonly MailerInterface $mailer,
        private readonly ParametreService $parametres,
    ) {
    }

    /**
     * @param iterable<Utilisateur> $destinataires
     * @param list<Utilisateur> $exclure comptes à ne pas prévenir (ex. l'auteur de l'action)
     */
    public function envoyer(iterable $destinataires, RubriqueNotification $rubrique, string $titre, string $message, ?string $lien = null, bool $urgente = false, array $exclure = []): void
    {
        $vus = array_map(static fn (Utilisateur $u) => $u->getId(), $exclure);

        foreach ($destinataires as $destinataire) {
            if (!$destinataire->isActive() || \in_array($destinataire->getId(), $vus, true)) {
                continue;
            }
            $vus[] = $destinataire->getId();

            $notification = new Notification($destinataire, $rubrique, $titre, $message, $lien, $urgente);
            $this->notifications->add($notification);

            if ($urgente || $this->mode($destinataire) === ModeNotification::IMMEDIAT) {
                $this->envoyerEmail($destinataire, $titre, $message);
                $notification->marquerEnvoyee();
            }
        }
    }

    public function envoyerEmail(Utilisateur $destinataire, string $sujet, string $texte): bool
    {
        $email = (new Email())
            ->from($this->parametres->get(ParametreCle::EMAIL_ENVOI))
            ->to($destinataire->getEmail())
            ->subject('[PNSM 360] ' . $sujet)
            ->text($texte);

        try {
            $this->mailer->send($email);

            return true;
        } catch (TransportExceptionInterface) {
            return false;
        }
    }

    public function flush(): void
    {
        $this->notifications->flush();
    }

    private function mode(Utilisateur $utilisateur): ModeNotification
    {
        return $this->notifications->findPreference($utilisateur)?->getMode() ?? ModeNotification::IMMEDIAT;
    }
}
