<?php

namespace App\Assistance\Infrastructure\Llm;

use App\Assistance\Application\Port\ModeleLangage;
use App\Shared\Domain\Exception\DomainException;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * API generateContent de Google Gemini. La clé vient de l'environnement (jamais de la base ni du dépôt).
 */
class GeminiClient implements ModeleLangage
{
    private const URL = 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent';

    public function __construct(
        private readonly HttpClientInterface $http,
        private readonly string $apiKey,
        private readonly string $modele,
    ) {
    }

    public function configure(): bool
    {
        return trim($this->apiKey) !== '' && trim($this->modele) !== '';
    }

    public function repondre(string $systeme, string $demande, array $pieces = [], int $maxJetons = 1500): string
    {
        $this->configure() || throw new DomainException('L\'assistance n\'est pas configurée : la clé du service d\'intelligence artificielle est absente du serveur.', 409);
        $parties = [];
        foreach ($pieces as $p) {
            $parties[] = ['inlineData' => ['mimeType' => $p['mime'], 'data' => base64_encode($p['contenu'])]];
        }
        $parties[] = ['text' => $demande];

        try {
            $reponse = $this->http->request('POST', sprintf(self::URL, rawurlencode($this->modele)), [
                'headers' => ['x-goog-api-key' => $this->apiKey],
                'json' => [
                    'systemInstruction' => ['parts' => [['text' => $systeme]]],
                    'contents' => [['role' => 'user', 'parts' => $parties]],
                    'generationConfig' => ['maxOutputTokens' => $maxJetons],
                ],
                'timeout' => 60,
            ]);
            $donnees = $reponse->toArray(false);
            $reponse->getStatusCode() < 300 || throw new DomainException('Le service d\'assistance a refusé la demande (' . ($donnees['error']['message'] ?? 'erreur') . ').', 502);
        } catch (ExceptionInterface) {
            throw new DomainException('Le service d\'assistance est injoignable. Réessayez dans un instant.', 502);
        }

        $morceaux = $donnees['candidates'][0]['content']['parts'] ?? [];
        $texte = trim(implode("\n", array_map(static fn (array $m) => $m['text'] ?? '', $morceaux)));
        $texte !== '' || throw new DomainException('L\'assistance n\'a rien proposé.', 502);

        return $texte;
    }
}
