<?php

namespace App\Tests\Parametrage;

use App\Parametrage\Application\Service\CalendrierService;
use App\Parametrage\Domain\Repository\JourFerieRepositoryInterface;
use PHPUnit\Framework\TestCase;

final class CalendrierServiceTest extends TestCase
{
    private CalendrierService $calendrier;

    protected function setUp(): void
    {
        $jours = $this->createStub(JourFerieRepositoryInterface::class);
        $jours->method('existsOn')->willReturn(false);
        $this->calendrier = new CalendrierService($jours);
    }

    public function testLeWeekEndEtLesFeriesFixesNeSontPasOuvres(): void
    {
        self::assertFalse($this->calendrier->estJourOuvre(new \DateTimeImmutable('2026-12-19'))); // samedi
        self::assertFalse($this->calendrier->estJourOuvre(new \DateTimeImmutable('2026-08-07'))); // fête nationale
        self::assertTrue($this->calendrier->estJourOuvre(new \DateTimeImmutable('2026-12-21')));
    }

    public function testAjouterJoursOuvresSauteLeWeekEnd(): void
    {
        $fin = $this->calendrier->ajouterJoursOuvres(new \DateTimeImmutable('2026-12-18'), 2); // vendredi
        self::assertSame('2026-12-22', $fin->format('Y-m-d'));
    }

    public function testJoursOuvresEntre(): void
    {
        $nb = $this->calendrier->joursOuvresEntre(new \DateTimeImmutable('2026-12-21'), new \DateTimeImmutable('2026-12-28'));
        self::assertSame(4, $nb); // 22,23,24,28 (25 férié)
    }
}
