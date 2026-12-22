<?php

namespace App\Notification\UI\Controller;

use App\Notification\Application\DTO\PreferenceRequest;
use App\Notification\Application\UseCase\NotificationUseCase;
use App\Notification\Domain\Enum\RubriqueNotification;
use App\Shared\Application\Service\PageRequest;
use App\Shared\UI\Controller\ApiInterface;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Chaque compte ne voit et ne modifie que ses propres notifications.
 */
#[Route('/notifications')]
#[OA\Tag(name: 'Notifications')]
class NotificationController extends ApiInterface
{
    #[Route('', name: 'api_notification_index', methods: ['GET'])]
    public function index(Request $request, NotificationUseCase $use): JsonResponse
    {
        $filtre = \in_array($request->query->getString('filtre'), ['non_lues', 'urgentes'], true) ? $request->query->getString('filtre') : 'toutes';

        return $this->responsePage($use->lister($this->acteur(), PageRequest::fromRequest($request), $filtre, RubriqueNotification::tryFrom($request->query->getString('rubrique'))));
    }

    #[Route('/non-lues', name: 'api_notification_unread', methods: ['GET'])]
    public function nonLues(NotificationUseCase $use): JsonResponse
    {
        return $this->responseData(['count' => $use->nonLues($this->acteur())]);
    }

    #[Route('/{id}/lire', name: 'api_notification_read', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function lire(int $id, NotificationUseCase $use): JsonResponse
    {
        return $this->responseData($use->lire($id, $this->acteur()));
    }

    #[Route('/lire-tout', name: 'api_notification_read_all', methods: ['POST'])]
    public function toutLire(NotificationUseCase $use): JsonResponse
    {
        return $this->responseData(['marquees' => $use->toutLire($this->acteur())]);
    }

    #[Route('/preferences', name: 'api_notification_pref_show', methods: ['GET'])]
    public function preference(NotificationUseCase $use): JsonResponse
    {
        return $this->responseData(['mode' => $use->mode($this->acteur())->value]);
    }

    #[Route('/preferences', name: 'api_notification_pref_update', methods: ['PUT'])]
    public function changerPreference(#[MapRequestPayload] PreferenceRequest $demande, NotificationUseCase $use): JsonResponse
    {
        return $this->responseData(['mode' => $use->changerMode($this->acteur(), $demande->mode)->value]);
    }
}
