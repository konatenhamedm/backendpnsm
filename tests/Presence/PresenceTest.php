<?php

namespace App\Tests\Presence;

use App\Presence\Application\Service\CodeQrService;
use App\Presence\Domain\Circuit\AbsenceCircuit;
use App\Presence\Domain\Enum\StatutAbsence;
use App\Presence\Domain\Enum\StatutJour;
use PHPUnit\Framework\TestCase;

final class PresenceTest extends TestCase
{
    public function testCircuitAbsenceCoherent(): void
    {
        $vus = [];
        foreach ((new AbsenceCircuit())->transitions() as $t) {
            foreach ([...$t->depuis, $t->vers] as $etape) {
                self::assertNotNull(StatutAbsence::tryFrom($etape), $etape);
            }
            foreach ($t->depuis as $depuis) {
                self::assertArrayNotHasKey($t->action . '@' . $depuis, $vus);
                $vus[$t->action . '@' . $depuis] = true;
            }
            if ($t->action === 'refuser') {
                self::assertTrue($t->motifObligatoire);
            }
        }
    }

    public function testStatutsDuJour(): void
    {
        self::assertTrue(StatutJour::TELETRAVAIL->estPresence());
        self::assertFalse(StatutJour::EN_MISSION->estPresence());
        self::assertTrue(StatutJour::EN_ATELIER->estActivite());
        self::assertFalse(StatutJour::ABSENT_NON_JUSTIFIE->estActivite());
        self::assertFalse(StatutAbsence::REFUSEE->estActive());
        self::assertTrue(StatutAbsence::ACCORDEE->estActive());
    }

    public function testCodeQrChangeChaqueJour(): void
    {
        $qr = new CodeQrService('secret');
        $lundi = new \DateTimeImmutable('2026-12-21');
        self::assertSame($qr->pour($lundi), $qr->pour($lundi->setTime(15, 0)));
        self::assertNotSame($qr->pour($lundi), $qr->pour($lundi->modify('+1 day')));
        self::assertTrue($qr->estValide(strtolower($qr->pour($lundi)), $lundi));
        self::assertFalse($qr->estValide('FAUX', $lundi));
    }
}
