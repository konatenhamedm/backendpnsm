<?php

namespace App\Reunion\UI\Controller;

use App\Reunion\Application\DTO\EmargerRequest;
use App\Reunion\Application\UseCase\EmargerUseCase;
use App\Shared\UI\Controller\ApiInterface;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Page publique du QR code (/presence/:code), sans compte : seule la signature de présence est possible.
 */
#[Route('/public/presence/{code}', requirements: ['code' => '[a-f0-9]{16}'])]
#[OA\Tag(name: 'Présence en réunion (public)')]
class PresencePubliqueController extends ApiInterface
{
    #[Route('', name: 'api_presence_publique_infos', methods: ['GET'])]
    public function infos(string $code, EmargerUseCase $use): JsonResponse
    {
        return $this->responseData($use->infos($code));
    }

    #[Route('', name: 'api_presence_publique_signer', methods: ['POST'])]
    public function signer(string $code, #[MapRequestPayload] EmargerRequest $demande, EmargerUseCase $use): JsonResponse
    {
        return $this->responseCreated($use->signer($code, $demande));
    }
}
