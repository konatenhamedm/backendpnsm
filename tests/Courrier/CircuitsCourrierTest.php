<?php

namespace App\Tests\Courrier;

use App\Courrier\Domain\Circuit\CourrierArriveeCircuit;
use App\Courrier\Domain\Circuit\CourrierDepartCircuit;
use App\Courrier\Domain\Enum\StatutCourrier;
use PHPUnit\Framework\TestCase;

final class CircuitsCourrierTest extends TestCase
{
    public function testLesTransitionsUtilisentDesEtapesConnuesEtSansDoublon(): void
    {
        foreach ([new CourrierArriveeCircuit(), new CourrierDepartCircuit()] as $circuit) {
            $vus = [];
            foreach ($circuit->transitions() as $t) {
                foreach ([...$t->depuis, $t->vers] as $etape) {
                    self::assertNotNull(StatutCourrier::tryFrom($etape), $etape);
                }
                foreach ($t->depuis as $depuis) {
                    self::assertArrayNotHasKey($t->action . '@' . $depuis, $vus);
                    $vus[$t->action . '@' . $depuis] = true;
                }
            }
        }
    }

    public function testLeCircuitArriveeALesHuitEtapesDuCahierDesCharges(): void
    {
        $etapes = array_unique(array_merge(...array_map(static fn ($t) => [...$t->depuis, $t->vers], (new CourrierArriveeCircuit())->transitions())));
        foreach (['ENREGISTRE', 'TRANSMIS', 'IMPUTE', 'EN_TRAITEMENT', 'EN_VISA', 'REPONDU', 'CLOTURE', 'ARCHIVE'] as $etape) {
            self::assertContains($etape, $etapes);
        }
    }
}
