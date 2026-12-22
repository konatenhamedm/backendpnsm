<?php

namespace App\Tests\Assistance;

use App\Assistance\Application\Service\Assistant;
use App\Assistance\Infrastructure\Llm\GeminiClient;
use App\Shared\Domain\Exception\DomainException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class AssistanceTest extends TestCase
{
    public function testSansCleLAssistanceEstIndisponible(): void
    {
        $client = new GeminiClient(new MockHttpClient(), '', 'm');
        self::assertFalse($client->configure());
        $this->expectException(DomainException::class);
        $client->repondre('s', 'd');
    }

    public function testLaReponseTexteEstRecomposeEtLaCleEstEnvoyeEnEntete(): void
    {
        $vu = [];
        $http = new MockHttpClient(function (string $methode, string $url, array $options) use (&$vu) {
            $vu = ['url' => $url, 'entetes' => $options['headers'], 'corps' => json_decode($options['body'], true)];

            return new MockResponse(json_encode(['candidates' => [['content' => ['parts' => [['text' => 'Bonjour'], ['text' => 'Monsieur']]]]]]));
        });
        $texte = (new GeminiClient($http, 'cle-test', 'modele-test'))->repondre('système', 'demande', [['mime' => 'application/pdf', 'contenu' => 'x']]);

        self::assertSame("Bonjour\nMonsieur", $texte);
        self::assertSame('https://generativelanguage.googleapis.com/v1beta/models/modele-test:generateContent', $vu['url']);
        self::assertContains('x-goog-api-key: cle-test', $vu['entetes']);
        self::assertSame('application/pdf', $vu['corps']['contents'][0]['parts'][0]['inlineData']['mimeType']);
        self::assertSame('système', $vu['corps']['systemInstruction']['parts'][0]['text']);
    }

    public function testUneErreurDuServiceDevientUneErreurMetier(): void
    {
        $http = new MockHttpClient(new MockResponse(json_encode(['error' => ['message' => 'quota']]), ['http_code' => 429]));
        $this->expectException(DomainException::class);
        (new GeminiClient($http, 'cle', 'm'))->repondre('s', 'd');
    }

    public function testLeJsonEntoureDeTexteEstExtrait(): void
    {
        self::assertSame(['a' => 1], Assistant::json("Voici :\n```json\n{\"a\": 1}\n```"));
        $this->expectException(DomainException::class);
        Assistant::json('pas de json');
    }
}
