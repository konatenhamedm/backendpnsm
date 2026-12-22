<?php

namespace App\Shared\UI\Controller;

use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Application\Service\Page;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * Socle des contrôleurs API : enveloppe de réponse unique {code, message, data, errors, meta}.
 */
abstract class ApiInterface extends AbstractController
{
    private SerializerInterface $serializer;

    #[Required]
    public function setSerializer(SerializerInterface $serializer): void
    {
        $this->serializer = $serializer;
    }

    protected function responseData(mixed $data = null, int $status = 200, string $message = 'Opération effectuée avec succès'): JsonResponse
    {
        return new JsonResponse([
            'code' => $status,
            'message' => $message,
            'data' => $this->normalize($data),
            'errors' => [],
        ], $status);
    }

    protected function responsePage(Page $page): JsonResponse
    {
        return new JsonResponse([
            'code' => 200,
            'message' => 'Opération effectuée avec succès',
            'data' => $this->normalize($page->items),
            'errors' => [],
            'meta' => $page->meta(),
        ]);
    }

    protected function responseCreated(mixed $data): JsonResponse
    {
        return $this->responseData($data, 201, 'Ressource créée avec succès');
    }

    protected function responseEmpty(): JsonResponse
    {
        return $this->responseData(null, 200);
    }

    protected function acteur(): Utilisateur
    {
        $utilisateur = $this->getUser();
        \assert($utilisateur instanceof Utilisateur);

        return $utilisateur;
    }

    private function normalize(mixed $data): mixed
    {
        if ($data === null || is_scalar($data)) {
            return $data;
        }

        return json_decode($this->serializer->serialize($data, 'json'), true);
    }
}
