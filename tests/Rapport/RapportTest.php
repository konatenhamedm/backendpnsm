<?php

namespace App\Tests\Rapport;

use App\Parametrage\Application\Service\CalendrierService;
use App\Parametrage\Application\Service\ParametreService;
use App\Parametrage\Domain\Enum\CodeReferentiel;
use App\Rapport\Application\Service\EcheanceRapportService;
use App\Rapport\Domain\Circuit\RapportDirectionCircuit;
use App\Rapport\Domain\Circuit\RapportPoleCircuit;
use App\Rapport\Domain\Enum\StatutRapport;
use PHPUnit\Framework\TestCase;

final class RapportTest extends TestCase
{
    public function testCircuitsCoherents(): void
    {
        foreach ([new RapportPoleCircuit(), new RapportDirectionCircuit()] as $circuit) {
            $vus = [];
            foreach ($circuit->transitions() as $t) {
                foreach ([...$t->depuis, $t->vers] as $etape) {
                    self::assertNotNull(StatutRapport::tryFrom($etape), $etape);
                }
                foreach ($t->depuis as $depuis) {
                    self::assertArrayNotHasKey($t->action . '@' . $depuis, $vus, $circuit->code());
                    $vus[$t->action . '@' . $depuis] = true;
                }
                if (str_starts_with($t->action, 'rejeter') || str_starts_with($t->action, 'renvoyer')) {
                    self::assertTrue($t->motifObligatoire, $t->action);
                }
            }
        }
    }

    public function testLesSynthesesSautentLEtapeDuPole(): void
    {
        $actions = array_map(static fn ($t) => $t->action, (new RapportDirectionCircuit())->transitions());
        self::assertNotContains('valider_pole', $actions);
        self::assertNotContains('soumettre', $actions);
        self::assertContains('valider_pole', array_map(static fn ($t) => $t->action, (new RapportPoleCircuit())->transitions()));
    }

    public function testEcheancesDuCahierDesCharges(): void
    {
        $parametres = $this->createStub(ParametreService::class);
        $parametres->method('getInt')->willReturn(5);
        $calendrier = $this->createStub(CalendrierService::class);
        $calendrier->method('ajouterJoursOuvres')->willReturn(new \DateTimeImmutable('2027-01-14'));
        $service = new EcheanceRapportService($calendrier, $parametres);
        $types = CodeReferentiel::TYPE_RAPPORT->valeursInitiales();
        $echeance = static fn (string $type, string $fin) => $service->calculer($types[$type][1]['echeance'], new \DateTimeImmutable($fin))?->format('Y-m-d');

        self::assertSame('2027-01-05', $echeance('MENSUEL_POLE', '2026-12-31'));
        self::assertSame('2027-01-10', $echeance('MENSUEL_DIRECTION', '2026-12-31'));
        self::assertSame('2027-01-15', $echeance('TRIMESTRIEL', '2026-12-31'));
        self::assertSame('2027-01-31', $echeance('ANNUEL', '2026-12-31'));
        self::assertSame('2027-01-14', $echeance('PONCTUEL', '2026-12-31'));
        self::assertNull($service->calculer(null, new \DateTimeImmutable('2026-12-31')));
    }

    public function testReferentielsPrechargesComplets(): void
    {
        foreach (CodeReferentiel::cases() as $referentiel) {
            self::assertNotEmpty($referentiel->valeursInitiales(), $referentiel->value);
        }
        self::assertCount(7, CodeReferentiel::TYPE_RAPPORT->valeursInitiales());
        foreach (CodeReferentiel::TYPE_RAPPORT->valeursInitiales() as [$libelle, $meta]) {
            self::assertContains($meta['circuit'], ['POLE', 'DIRECTION']);
            self::assertCount(4, $meta['rubriques']);
        }
    }
}
