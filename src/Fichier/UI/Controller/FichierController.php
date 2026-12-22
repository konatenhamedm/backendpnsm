<?php

namespace App\Fichier\UI\Controller;

use App\Fichier\Application\DTO\FichierResponse;
use App\Fichier\Application\Service\FichierService;
use App\Shared\UI\Controller\ApiInterface;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/fichiers')]
#[OA\Tag(name: 'Fichiers')]
class FichierController extends ApiInterface
{
    /** Dépose une pièce (multipart, champ « fichier »). Son identifiant se joint ensuite à un dossier. */
    #[Route('', name: 'api_fichier_upload', methods: ['POST'])]
    public function upload(Request $request, FichierService $fichiers): JsonResponse
    {
        return $this->responseCreated(FichierResponse::from($fichiers->enregistrer($request->files->get('fichier'))));
    }

    /** Sert le contenu de la pièce, affichable dans le navigateur (PDF, image). */
    #[Route('/{id}/contenu', name: 'api_fichier_contenu', methods: ['GET'])]
    public function contenu(string $id, FichierService $fichiers): BinaryFileResponse
    {
        [$fichier, $chemin] = $fichiers->ouvrir($id);
        $reponse = new BinaryFileResponse($chemin);
        $reponse->headers->set('Content-Type', $fichier->getMime());
        $reponse->setContentDisposition(ResponseHeaderBag::DISPOSITION_INLINE, $fichier->getNomOriginal(), 'fichier');

        return $reponse;
    }
}
