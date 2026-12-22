<?php

namespace App\Guichet\Application\Service;

use App\Parametrage\Application\Service\ParametreCle;
use App\Parametrage\Application\Service\ParametreService;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

/**
 * E-mails adressés au public (code de vérification, accusé, réponse). Une panne d'envoi n'empêche jamais le dépôt.
 */
class GuichetMailer
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly ParametreService $parametres,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function envoyer(string $destinataire, string $sujet, string $texte): bool
    {
        try {
            $this->mailer->send((new Email())->from($this->parametres->get(ParametreCle::EMAIL_ENVOI))->to($destinataire)->subject($sujet)->text($texte));

            return true;
        } catch (\Throwable $e) {
            $this->logger->warning('E-mail du guichet non envoyé : ' . $e->getMessage());

            return false;
        }
    }
}
