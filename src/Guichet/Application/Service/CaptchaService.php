<?php

namespace App\Guichet\Application\Service;

use App\Shared\Domain\Exception\DomainException;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Défi anti-robot du guichet public, sans service externe : un petit calcul écrit en toutes lettres.
 * Le défi est un jeton signé (l'attendu n'y figure qu'en empreinte), valable 10 minutes, utilisable une seule fois
 * et pas avant 2 secondes : un robot qui répond instantanément ou rejoue un jeton est refusé.
 */
class CaptchaService
{
    private const VALIDITE = 600;
    private const DELAI_MINIMAL = 2;
    private const MOTS = ['zéro', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf', 'dix', 'onze', 'douze', 'treize', 'quatorze', 'quinze', 'seize', 'dix-sept', 'dix-huit', 'dix-neuf', 'vingt'];

    public function __construct(
        #[Autowire('%kernel.secret%')]
        private readonly string $secret,
        #[Autowire(service: 'cache.app')]
        private readonly CacheItemPoolInterface $cache,
        #[Autowire('%kernel.environment%')]
        private readonly string $environnement,
    ) {
    }

    /**
     * @return array{jeton: string, question: string, reponseDemo?: string}
     */
    public function defi(): array
    {
        [$a, $b] = [random_int(2, 10), random_int(2, 9)];
        [$question, $reponse] = match (random_int(0, 2)) {
            0 => [sprintf('Combien font %s plus %s ?', self::MOTS[$a], self::MOTS[$b]), $a + $b],
            1 => [sprintf('Combien font %s moins %s ?', self::MOTS[$a + $b], self::MOTS[$b]), $a],
            default => [sprintf('Combien font %s fois %s ?', self::MOTS[$b % 4 + 2], self::MOTS[$a % 3 + 2]), ($b % 4 + 2) * ($a % 3 + 2)],
        };
        $charge = rtrim(strtr(base64_encode(json_encode(['nbf' => time() + self::DELAI_MINIMAL, 'exp' => time() + self::VALIDITE, 'n' => bin2hex(random_bytes(6)), 'h' => $this->empreinte((string) $reponse)], \JSON_THROW_ON_ERROR)), '+/', '-_'), '=');

        return ['jeton' => $charge . '.' . $this->signer($charge), 'question' => $question] + ($this->environnement === 'prod' ? [] : ['reponseDemo' => (string) $reponse]);
    }

    /**
     * @throws DomainException si la réponse manque, est fausse, trop rapide, expirée ou déjà utilisée
     */
    public function verifier(?string $jeton, ?string $reponse): void
    {
        [$charge, $signature] = array_pad(explode('.', (string) $jeton, 2), 2, '');
        $donnees = hash_equals($this->signer($charge), $signature) ? json_decode((string) base64_decode(strtr($charge, '-_', '+/')), true) : null;
        if (!\is_array($donnees) || trim((string) $reponse) === '') {
            throw new DomainException('Répondez à la question de vérification.', 422);
        }
        if (time() > ($donnees['exp'] ?? 0)) {
            throw new DomainException('La question a expiré : une nouvelle vous est proposée.', 422);
        }
        if (time() < ($donnees['nbf'] ?? \PHP_INT_MAX)) {
            throw new DomainException('Vous avez répondu trop vite : patientez un instant.', 422);
        }
        $usage = $this->cache->getItem('captcha_' . $donnees['n']);
        if ($usage->isHit() || !hash_equals((string) $donnees['h'], $this->empreinte(preg_replace('/\D/', '', $reponse)))) {
            throw new DomainException('Réponse incorrecte à la question de vérification.', 422);
        }
        $this->cache->save($usage->set(true)->expiresAfter(self::VALIDITE));
    }

    private function empreinte(string $reponse): string
    {
        return hash_hmac('sha256', 'reponse:' . $reponse, $this->secret);
    }

    private function signer(string $charge): string
    {
        return hash_hmac('sha256', $charge, $this->secret);
    }
}
