<?php

namespace App\Guichet\UI\Controller;

use App\Guichet\Application\DTO\CodeEmailRequest;
use App\Guichet\Application\DTO\DemandeRdvPublicRequest;
use App\Guichet\Application\DTO\EchangePublicRequest;
use App\Guichet\Application\Service\CaptchaService;
use App\Guichet\Application\UseCase\GuichetPublicUseCase;
use App\Guichet\Application\UseCase\VerifierDocumentUseCase;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\UI\Controller\ApiInterface;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Guichet public : aucune authentification. Dépôt de demande, suivi, rendez-vous et vérification de documents.
 */
#[Route('/public')]
#[OA\Tag(name: 'Guichet public')]
class GuichetPublicController extends ApiInterface
{
    #[Route('/guichet/types', name: 'api_guichet_types', methods: ['GET'])]
    public function types(GuichetPublicUseCase $use): JsonResponse
    {
        return $this->responseData($use->types());
    }

    #[Route('/guichet/types-organisation', name: 'api_guichet_types_organisation', methods: ['GET'])]
    public function typesOrganisation(GuichetPublicUseCase $use): JsonResponse
    {
        return $this->responseData($use->typesOrganisation());
    }

    /** Question de vérification (anti-robot) à joindre aux envois de code, de message et de rendez-vous. */
    #[Route('/guichet/captcha', name: 'api_guichet_captcha', methods: ['GET'])]
    public function captcha(CaptchaService $captcha): JsonResponse
    {
        return $this->responseData($captcha->defi());
    }

    #[Route('/guichet/code', name: 'api_guichet_code', methods: ['POST'])]
    public function code(#[MapRequestPayload] CodeEmailRequest $demande, GuichetPublicUseCase $use): JsonResponse
    {
        return $this->responseData($use->envoyerCode($demande->email, $demande->captchaJeton, $demande->captchaReponse), message: 'Un code de vérification a été envoyé.');
    }

    /** Formulaire multipart : champs texte, `champs[code]` propres au type, `codeEmail`, et `pieces[]` (5 maximum). */
    #[Route('/guichet/demandes', name: 'api_guichet_deposer', methods: ['POST'])]
    public function deposer(Request $request, GuichetPublicUseCase $use): JsonResponse
    {
        $pieces = $request->files->get('pieces') ?? [];

        return $this->responseCreated($use->deposer($request->request->all(), array_values(\is_array($pieces) ? $pieces : [$pieces])));
    }

    #[Route('/guichet/suivi', name: 'api_guichet_suivi', methods: ['GET'])]
    public function suivi(Request $request, GuichetPublicUseCase $use): JsonResponse
    {
        return $this->responseData($use->suivi((string) $request->query->get('reference'), (string) $request->query->get('email')));
    }

    /** Le demandeur écrit au secrétariat depuis son suivi (référence + e-mail). */
    #[Route('/guichet/echanges', name: 'api_guichet_echanger', methods: ['POST'])]
    public function echanger(#[MapRequestPayload] EchangePublicRequest $message, GuichetPublicUseCase $use): JsonResponse
    {
        return $this->responseCreated($use->ecrire($message));
    }

    #[Route('/guichet/creneaux', name: 'api_guichet_creneaux', methods: ['GET'])]
    public function creneaux(Request $request, GuichetPublicUseCase $use): JsonResponse
    {
        $date = $request->query->get('date') ?: throw new DomainException('Indiquez ?date=AAAA-MM-JJ.', 422);

        return $this->responseData($use->creneaux(new \DateTimeImmutable($date)));
    }

    #[Route('/guichet/rendez-vous', name: 'api_guichet_rdv', methods: ['POST'])]
    public function rendezVous(#[MapRequestPayload] DemandeRdvPublicRequest $demande, GuichetPublicUseCase $use): JsonResponse
    {
        return $this->responseCreated($use->demanderRendezVous($demande));
    }

    #[Route('/verifier/{code}', name: 'api_public_verifier', requirements: ['code' => '[A-Fa-f0-9]{12}'], methods: ['GET'])]
    public function verifier(string $code, VerifierDocumentUseCase $use): JsonResponse
    {
        return $this->responseData($use->execute($code));
    }
}
