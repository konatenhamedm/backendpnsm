<?php

namespace App\Notification\UI\Controller;

use App\Parametrage\Application\Service\ParametreCle;
use App\Parametrage\Application\Service\ParametreService;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction;
use App\Security\UI\Attribute\RequiresPermission;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\UI\Controller\ApiInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Vérification de la messagerie : état du transport et envoi d'un message d'essai.
 */
#[Route('/administration/messagerie')]
#[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::PARAMETRER)]
class MailerController extends ApiInterface
{
    public function __construct(private readonly string $mailerDsn)
    {
    }

    /** Jamais d'identifiant ni de mot de passe : seulement le protocole et le serveur. */
    #[Route('', name: 'api_mailer_etat', methods: ['GET'])]
    public function etat(ParametreService $parametres): JsonResponse
    {
        $p = parse_url($this->mailerDsn) ?: [];
        $scheme = $p['scheme'] ?? 'inconnu';

        return $this->responseData(['transport' => $scheme, 'serveur' => $p['host'] ?? null, 'port' => $p['port'] ?? null, 'actif' => $scheme !== 'null', 'expediteur' => $parametres->get(ParametreCle::EMAIL_ENVOI)]);
    }

    #[Route('/test', name: 'api_mailer_test', methods: ['POST'])]
    public function test(Request $request, MailerInterface $mailer, ParametreService $parametres): JsonResponse
    {
        $destinataire = trim((string) ($request->toArray()['destinataire'] ?? ''));
        filter_var($destinataire, \FILTER_VALIDATE_EMAIL) || throw new DomainException('Indiquez une adresse e-mail valide.', 422);
        str_starts_with($this->mailerDsn, 'null:') && throw new DomainException('Aucun serveur de messagerie n\'est configuré (MAILER_DSN).', 409);
        try {
            $mailer->send((new Email())->from($parametres->get(ParametreCle::EMAIL_ENVOI))->to($destinataire)->subject('[PNSM 360] Message d\'essai')->text("La messagerie de la plateforme PNSM 360 fonctionne.\nCe message confirme que les notifications par e-mail peuvent être envoyées."));
        } catch (\Throwable $e) {
            throw new DomainException('Envoi impossible : ' . $e->getMessage(), 502);
        }

        return $this->responseData(['envoye' => true], message: 'Message d\'essai envoyé.');
    }
}
