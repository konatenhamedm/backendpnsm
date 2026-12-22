<?php

namespace App\Security\Infrastructure\Security;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Émission et contrôle des jetons JWT (HS256). Un jeton déconnecté est mis sur liste noire jusqu'à son expiration.
 */
class JwtService
{
    private readonly string $secret;

    public function __construct(
        #[Autowire('%jwt.secret%')] string $secret,
        #[Autowire('%jwt.ttl%')] private readonly int $ttl,
        private readonly CacheItemPoolInterface $cache,
    ) {
        if ($secret === '') {
            throw new \RuntimeException('JWT_SECRET doit être renseigné.');
        }
        // HS256 exige au moins 256 bits.
        $this->secret = strlen($secret) < 32 ? hash('sha256', $secret) : $secret;
    }

    public function getTtl(): int
    {
        return $this->ttl;
    }

    /**
     * @param array<string, mixed> $claims
     */
    public function generate(array $claims): string
    {
        $now = time();

        return JWT::encode([
            'iat' => $now,
            'exp' => $now + $this->ttl,
            'iss' => 'pnsm360',
            'jti' => bin2hex(random_bytes(16)),
            ...$claims,
        ], $this->secret, 'HS256');
    }

    /**
     * @return array<string, mixed>|null les revendications du jeton, ou null s'il est invalide, expiré ou révoqué
     */
    public function validate(string $token): ?array
    {
        try {
            $claims = (array) JWT::decode($token, new Key($this->secret, 'HS256'));
        } catch (\Throwable) {
            return null;
        }

        return isset($claims['jti']) && $this->cache->hasItem($this->cleListeNoire((string) $claims['jti'])) ? null : $claims;
    }

    public function revoke(string $token): void
    {
        $claims = $this->validate($token);
        if ($claims === null) {
            return;
        }

        $item = $this->cache->getItem($this->cleListeNoire((string) $claims['jti']));
        $item->set(true)->expiresAfter(max(1, (int) $claims['exp'] - time()));
        $this->cache->save($item);
    }

    private function cleListeNoire(string $jti): string
    {
        return 'jwt_revoque_' . $jti;
    }
}
