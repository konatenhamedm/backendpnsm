<?php

namespace App\Security\Infrastructure\Security;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

class JwtAuthenticator extends AbstractAuthenticator implements AuthenticationEntryPointInterface
{
    public function __construct(private readonly JwtService $jwt)
    {
    }

    public function supports(Request $request): bool
    {
        return str_starts_with((string) $request->headers->get('Authorization'), 'Bearer ');
    }

    public function authenticate(Request $request): Passport
    {
        $claims = $this->jwt->validate(substr((string) $request->headers->get('Authorization'), 7));

        if ($claims === null || !isset($claims['email'])) {
            throw new AuthenticationException('Jeton invalide ou expiré.');
        }

        return new SelfValidatingPassport(new UserBadge((string) $claims['email']));
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        return $this->reponse('Jeton invalide ou expiré.');
    }

    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        return $this->reponse('Authentification requise : jeton manquant ou invalide.');
    }

    private function reponse(string $message): JsonResponse
    {
        return new JsonResponse(['code' => 401, 'message' => $message, 'data' => null, 'errors' => [$message]], Response::HTTP_UNAUTHORIZED);
    }
}
