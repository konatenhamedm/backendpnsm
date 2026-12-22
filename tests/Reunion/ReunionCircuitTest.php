<?php

namespace App\Tests\Reunion;

use App\Reunion\Domain\Circuit\ReunionCircuit;
use App\Reunion\Domain\Enum\StatutReunion;
use App\Reunion\Domain\Enum\StatutDecision;
use PHPUnit\Framework\TestCase;

final class ReunionCircuitTest extends TestCase
{
    public function testTransitionsCoherentes(): void
    {
        $vus = [];
        foreach ((new ReunionCircuit())->transitions() as $t) {
            foreach ([...$t->depuis, $t->vers] as $etape) {
                self::assertNotNull(StatutReunion::tryFrom($etape), $etape);
            }
            foreach ($t->depuis as $depuis) {
                self::assertArrayNotHasKey($t->action . '@' . $depuis, $vus);
                $vus[$t->action . '@' . $depuis] = true;
            }
            if (\in_array($t->action, ['renvoyer_cr', 'annuler'], true)) {
                self::assertTrue($t->motifObligatoire);
            }
        }
    }

    public function testDecisionsAcceptees(): void
    {
        self::assertFalse(StatutReunion::CONVOQUEE->accepteDecisions());
        self::assertTrue(StatutReunion::EN_COURS->accepteDecisions());
        self::assertFalse(StatutReunion::CLOTUREE->accepteDecisions());
        self::assertSame('REALISEE', StatutDecision::REALISEE->value);
    }
}
