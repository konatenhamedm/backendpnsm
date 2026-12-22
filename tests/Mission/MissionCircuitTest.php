<?php

namespace App\Tests\Mission;

use App\Mission\Domain\Circuit\MissionCircuit;
use App\Mission\Domain\Enum\StatutMission;
use PHPUnit\Framework\TestCase;

final class MissionCircuitTest extends TestCase
{
    public function testTransitionsCoherentes(): void
    {
        $vus = [];
        foreach ((new MissionCircuit())->transitions() as $t) {
            foreach ([...$t->depuis, $t->vers] as $etape) {
                self::assertNotNull(StatutMission::tryFrom($etape), $etape);
            }
            foreach ($t->depuis as $depuis) {
                self::assertArrayNotHasKey($t->action . '@' . $depuis, $vus);
                $vus[$t->action . '@' . $depuis] = true;
            }
        }
    }

    public function testSeuleLaSignatureDuDirecteurOuvreLOrdreDeMission(): void
    {
        $signature = array_values(array_filter((new MissionCircuit())->transitions(), static fn ($t) => $t->action === 'signer'));
        self::assertCount(1, $signature);
        self::assertSame(StatutMission::ORDRE_SIGNE->value, $signature[0]->vers);
        self::assertTrue($signature[0]->separationDesTaches);
    }

    public function testOrdreSigne(): void
    {
        self::assertFalse(StatutMission::A_SIGNER->ordreSigne());
        self::assertTrue(StatutMission::EN_COURS->ordreSigne());
    }
}
