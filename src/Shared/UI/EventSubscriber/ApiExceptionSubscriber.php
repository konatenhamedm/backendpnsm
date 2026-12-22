<?php

namespace App\Shared\UI\EventSubscriber;

use App\Shared\Domain\Exception\DomainException;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Validator\Exception\ValidationFailedException;

/**
 * Transforme toute exception levée sur /api en réponse JSON homogène.
 * Les contrôleurs n'ont donc aucun try/catch à écrire.
 */
final class ApiExceptionSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly LoggerInterface $logger)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => 'onException'];
    }

    public function onException(ExceptionEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api')) {
            return;
        }

        $exception = $event->getThrowable();
        $validation = $this->findValidationFailure($exception);

        [$status, $message, $errors] = match (true) {
            $validation !== null => [422, 'Données invalides.', $this->violations($validation)],
            $exception instanceof DomainException => [$exception->getHttpStatus(), $exception->getMessage(), []],
            $exception instanceof HttpExceptionInterface => [$exception->getStatusCode(), $exception->getMessage(), []],
            default => [500, 'Erreur interne du serveur.', []],
        };

        if ($status >= 500) {
            $this->logger->error(sprintf('%s sur %s %s : %s (%s:%d)', $exception::class, $event->getRequest()->getMethod(), $event->getRequest()->getPathInfo(), $exception->getMessage(), basename($exception->getFile()), $exception->getLine()));
        }

        $event->setResponse(new JsonResponse([
            'code' => $status,
            'message' => $message,
            'data' => null,
            'errors' => $errors ?: [$message],
        ], $status));
    }

    private function findValidationFailure(\Throwable $exception): ?ValidationFailedException
    {
        for ($e = $exception; $e !== null; $e = $e->getPrevious()) {
            if ($e instanceof ValidationFailedException) {
                return $e;
            }
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    private function violations(ValidationFailedException $exception): array
    {
        $errors = [];
        foreach ($exception->getViolations() as $violation) {
            $errors[$violation->getPropertyPath()] = (string) $violation->getMessage();
        }

        return $errors;
    }
}
