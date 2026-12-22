<?php

namespace App\Security\UI\Controller;

use App\Security\Application\DTO\Auth\CodeDoubleFacteurRequest;
use App\Security\Application\DTO\Auth\LoginRequest;
use App\Security\Application\DTO\Auth\MotDePasseOublieRequest;
use App\Security\Application\DTO\Auth\ReinitialiserMotDePasseRequest;
use App\Security\Application\UseCase\Auth\GetCurrentUserUseCase;
use App\Security\Application\UseCase\Auth\PhotoProfilUseCase;
use App\Security\Application\UseCase\Auth\LoginUseCase;
use App\Security\Application\UseCase\Auth\LogoutUseCase;
use App\Security\Application\UseCase\Auth\MotDePasseOublieUseCase;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\UI\Controller\ApiInterface;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/auth')]
#[OA\Tag(name: 'Authentification')]
class AuthController extends ApiInterface
{
    #[Route('/login', name: 'api_auth_login', methods: ['POST'])]
    public function login(
        #[MapRequestPayload] LoginRequest $demande,
        Request $request,
        LoginUseCase $login,
        RateLimiterFactory $loginLimiter,
    ): JsonResponse {
        $limite = $loginLimiter->create(mb_strtolower($demande->email) . '|' . $request->getClientIp())->consume();
        if (!$limite->isAccepted()) {
            throw new DomainException('Trop de tentatives. Réessayez dans une minute.', 429);
        }

        return $this->responseData($login->execute($demande));
    }

    /** Deuxième étape de la connexion quand la double authentification est exigée. */
    #[Route('/verifier-code', name: 'api_auth_verifier_code', methods: ['POST'])]
    public function verifierCode(#[MapRequestPayload] CodeDoubleFacteurRequest $demande, Request $request, LoginUseCase $login, RateLimiterFactory $loginLimiter): JsonResponse
    {
        $loginLimiter->create('2fa|' . $request->getClientIp())->consume()->isAccepted() || throw new DomainException('Trop de tentatives. Réessayez dans une minute.', 429);

        return $this->responseData($login->verifierCode($demande->defi, $demande->code));
    }

    #[Route('/mot-de-passe-oublie', name: 'api_auth_mdp_oublie', methods: ['POST'])]
    public function motDePasseOublie(#[MapRequestPayload] MotDePasseOublieRequest $demande, Request $request, MotDePasseOublieUseCase $use, RateLimiterFactory $loginLimiter): JsonResponse
    {
        $loginLimiter->create('reset|' . $request->getClientIp())->consume()->isAccepted() || throw new DomainException('Trop de demandes. Réessayez dans une minute.', 429);

        return $this->responseData($use->demander($demande->email), message: 'Si cette adresse correspond à un compte, un lien de réinitialisation vient d\'être envoyé.');
    }

    #[Route('/reinitialiser-mot-de-passe', name: 'api_auth_mdp_reinitialiser', methods: ['POST'])]
    public function reinitialiser(#[MapRequestPayload] ReinitialiserMotDePasseRequest $demande, MotDePasseOublieUseCase $use): JsonResponse
    {
        $use->reinitialiser($demande->jeton, $demande->password);

        return $this->responseData(null, message: 'Votre mot de passe a été modifié. Vous pouvez vous connecter.');
    }

    #[Route('/logout', name: 'api_auth_logout', methods: ['POST'])]
    public function logout(Request $request, LogoutUseCase $logout): JsonResponse
    {
        $logout->execute(substr((string) $request->headers->get('Authorization'), 7));

        return $this->responseEmpty();
    }

    /** Photo de profil du compte connecté (multipart, champ « fichier » : JPEG ou PNG, 3 Mo). */
    #[Route('/photo', name: 'api_auth_photo', methods: ['POST'])]
    public function photo(Request $request, PhotoProfilUseCase $use): JsonResponse
    {
        return $this->responseData($use->definir($this->getUser(), $request->files->get('fichier')));
    }

    #[Route('/photo', name: 'api_auth_photo_retirer', methods: ['DELETE'])]
    public function retirerPhoto(PhotoProfilUseCase $use): JsonResponse
    {
        return $this->responseData($use->retirer($this->getUser()));
    }

    #[Route('/me', name: 'api_auth_me', methods: ['GET'])]
    public function me(GetCurrentUserUseCase $profil): JsonResponse
    {
        /** @var Utilisateur $utilisateur */
        $utilisateur = $this->getUser();

        return $this->responseData($profil->execute($utilisateur));
    }
}
