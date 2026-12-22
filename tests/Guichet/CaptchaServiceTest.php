<?php

namespace App\Tests\Guichet;

use App\Guichet\Application\Service\CaptchaService;
use App\Shared\Domain\Exception\DomainException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

final class CaptchaServiceTest extends TestCase
{
    private function service(): CaptchaService
    {
        return new CaptchaService('secret-de-test', new ArrayAdapter(), 'dev');
    }

    public function testUnRobotQuiRepondInstantanementEstRefuse(): void
    {
        $s = $this->service();
        $d = $s->defi();
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('trop vite');
        $s->verifier($d['jeton'], $d['reponseDemo']);
    }

    public function testLaBonneReponseNeServQuUneFois(): void
    {
        $s = $this->service();
        $d = $s->defi();
        sleep(3);
        $s->verifier($d['jeton'], ' ' . $d['reponseDemo'] . ' ');
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('incorrecte');
        $s->verifier($d['jeton'], $d['reponseDemo']);
    }

    public function testUneMauvaiseReponseUnJetonFalsifieOuVideSontRefuses(): void
    {
        $s = $this->service();
        $d = $s->defi();
        sleep(3);
        foreach ([[$d['jeton'], '999'], [$d['jeton'] . 'x', $d['reponseDemo']], ['n-importe-quoi', '1'], [null, null], [$d['jeton'], '']] as [$jeton, $reponse]) {
            try {
                $s->verifier($jeton, $reponse);
                self::fail('Accepté à tort : ' . json_encode([$jeton, $reponse]));
            } catch (DomainException $e) {
                self::assertSame(422, $e->getHttpStatus());
            }
        }
        $s->verifier($d['jeton'], $d['reponseDemo']);
        $this->addToAssertionCount(1);
    }

    public function testEnProductionLaReponseNEstJamaisRenvoyee(): void
    {
        self::assertArrayNotHasKey('reponseDemo', (new CaptchaService('s', new ArrayAdapter(), 'prod'))->defi());
    }
}
