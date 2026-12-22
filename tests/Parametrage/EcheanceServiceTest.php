<?php

namespace App\Tests\Parametrage;

use App\Parametrage\Application\Service\CalendrierService;
use App\Parametrage\Application\Service\EcheanceService;
use App\Parametrage\Application\Service\EtatEcheance;
use App\Parametrage\Application\Service\ParametreService;
use App\Parametrage\Domain\Repository\JourFerieRepositoryInterface;
use PHPUnit\Framework\TestCase;

final class EcheanceServiceTest extends TestCase
{
    private EcheanceService $service;

    protected function setUp(): void
    {
        $jours = $this->createStub(JourFerieRepositoryInterface::class);
        $parametres = $this->createStub(ParametreService::class);
        $parametres->method('getInt')->willReturnCallback(static fn ($cle) => $cle->value === 'seuil_orange_pourcent' ? 25 : 48);
        $this->service = new EcheanceService(new CalendrierService($jours), $parametres);
    }

    public function testVertOrangeRouge(): void
    {
        $lundi = new \DateTimeImmutable('2026-12-21 09:00');

        self::assertSame(EtatEcheance::VERT, $this->service->evaluer(new \DateTimeImmutable('2026-12-31'), 7, false, $lundi)->couleur);
        self::assertSame(EtatEcheance::ORANGE, $this->service->evaluer(new \DateTimeImmutable('2026-12-22'), 7, false, $lundi)->couleur);

        $retard = $this->service->evaluer(new \DateTimeImmutable('2026-12-16'), 7, false, $lundi);
        self::assertSame(EtatEcheance::ROUGE, $retard->couleur);
        self::assertTrue($retard->escalade);
    }

    public function testGrisSiClotureOuSansEcheance(): void
    {
        self::assertSame(EtatEcheance::GRIS, $this->service->evaluer(new \DateTimeImmutable('2026-01-01'), 7, true)->couleur);
        self::assertSame(EtatEcheance::GRIS, $this->service->evaluer(null, null, false)->couleur);
    }
}
