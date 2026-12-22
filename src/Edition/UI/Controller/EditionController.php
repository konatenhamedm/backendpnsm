<?php

namespace App\Edition\UI\Controller;

use App\Edition\Application\UseCase\GenererPdfUseCase;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction;
use App\Security\UI\Attribute\RequiresPermission;
use App\Shared\UI\Controller\ApiInterface;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Documents officiels en PDF (A4, modèle officiel, QR de vérification), servis en ligne.
 * L'accès suit celui du dossier : qui voit la fiche peut imprimer le document.
 */
#[OA\Tag(name: 'Édition PDF')]
class EditionController extends ApiInterface
{
    #[Route('/courriers/{id}/pdf', name: 'api_pdf_courrier', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function courrier(int $id, GenererPdfUseCase $use): Response
    {
        return $this->pdf($use->courrierDepart($id, $this->acteur()));
    }

    #[Route('/courriers/{id}/decharge', name: 'api_pdf_decharge', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function decharge(int $id, GenererPdfUseCase $use): Response
    {
        return $this->pdf($use->decharge($id, $this->acteur()));
    }

    #[Route('/courriers/{id}/cachet', name: 'api_pdf_cachet_arrivee', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function cachetArrivee(int $id, GenererPdfUseCase $use): Response
    {
        return $this->pdf($use->cachetArrivee($id, $this->acteur()));
    }

    #[Route('/missions/{id}/ordre-pdf', name: 'api_pdf_ordre_mission', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function ordreMission(int $id, GenererPdfUseCase $use): Response
    {
        return $this->pdf($use->ordreMission($id, $this->acteur()));
    }

    #[Route('/notes-de-service/{id}/pdf', name: 'api_pdf_note_service', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function noteService(int $id, GenererPdfUseCase $use): Response
    {
        return $this->pdf($use->noteService($id, $this->acteur()));
    }

    #[Route('/attestations/{id}/pdf', name: 'api_pdf_attestation', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[RequiresPermission(ModuleCode::DOCUMENTS, PermissionAction::LIRE)]
    public function attestation(int $id, GenererPdfUseCase $use): Response
    {
        return $this->pdf($use->attestation($id, $this->acteur()));
    }

    #[Route('/bons-de-commande/{id}/pdf', name: 'api_pdf_bon_commande', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[RequiresPermission(ModuleCode::DOCUMENTS, PermissionAction::LIRE)]
    public function bonCommande(int $id, GenererPdfUseCase $use): Response
    {
        return $this->pdf($use->bonCommande($id, $this->acteur()));
    }

    #[Route('/reunions/{id}/liste-presence', name: 'api_pdf_liste_presence', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function listePresence(int $id, GenererPdfUseCase $use): Response
    {
        return $this->pdf($use->listePresence($id, $this->acteur()));
    }

    /**
     * @param array{0: string, 1: string} $document
     */
    private function pdf(array $document): Response
    {
        return new Response($document[0], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_INLINE, $document[1]),
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
