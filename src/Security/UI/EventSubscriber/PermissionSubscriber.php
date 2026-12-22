<?php

namespace App\Security\UI\EventSubscriber;

use App\Security\Application\Service\PermissionChecker;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\UI\Attribute\RequiresPermission;
use App\Shared\Domain\Exception\ForbiddenException;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerArgumentsEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Applique l'attribut #[RequiresPermission] avant l'exécution du contrôleur.
 */
final class PermissionSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly Security $security, private readonly PermissionChecker $checker)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::CONTROLLER_ARGUMENTS => 'onController'];
    }

    public function onController(ControllerArgumentsEvent $event): void
    {
        $exigences = $event->getAttributes(RequiresPermission::class);
        if ($exigences === []) {
            return;
        }

        $utilisateur = $this->security->getUser();
        if (!$utilisateur instanceof Utilisateur) {
            throw new ForbiddenException('Authentification requise.');
        }

        /** @var RequiresPermission $exigence */
        foreach ($exigences as $exigence) {
            if (!$this->checker->peut($utilisateur, $exigence->module, $exigence->action)) {
                throw new ForbiddenException();
            }
        }
    }
}
