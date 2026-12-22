<?php

namespace App\Tests\Planification;

use App\Planification\Application\Service\TacheRunner;
use App\Planification\Domain\Entity\Tache;
use App\Planification\Domain\Enum\StatutExecution;
use App\Planification\Domain\Model\TacheAutomatique;
use App\Planification\Domain\Repository\TacheRepositoryInterface;
use PHPUnit\Framework\TestCase;

final class TacheRunnerTest extends TestCase
{
    private function tache(string $code, callable $action): TacheAutomatique
    {
        return new class($code, $action) implements TacheAutomatique {
            public function __construct(private string $code, private $action)
            {
            }

            public function code(): string
            {
                return $this->code;
            }

            public function libelle(): string
            {
                return $this->code;
            }

            public function frequence(): string
            {
                return '0 8 * * *';
            }

            public function executer(): int
            {
                return ($this->action)();
            }
        };
    }

    private function runner(TacheAutomatique ...$taches): TacheRunner
    {
        $repo = $this->createStub(TacheRepositoryInterface::class);
        $repo->method('findOrCreate')->willReturnCallback(static fn (string $code) => new Tache($code));

        return new TacheRunner($taches, $repo);
    }

    public function testUneTacheEnEchecEstJournaliseeSansInterrompre(): void
    {
        $runner = $this->runner($this->tache('a', static fn () => throw new \RuntimeException('boum')), $this->tache('b', static fn () => 3));

        $echec = $runner->lancer('a');
        self::assertSame(StatutExecution::ECHEC, $echec->getStatut());
        self::assertSame('boum', $echec->getMessage());
        self::assertSame(3, $runner->lancer('b')->getTraites());
    }

    public function testUneTacheDesactiveeNeTournePasSeule(): void
    {
        $repo = $this->createStub(TacheRepositoryInterface::class);
        $inactive = new Tache('a');
        $inactive->activer(false);
        $repo->method('findOrCreate')->willReturn($inactive);
        $runner = new TacheRunner([$this->tache('a', static fn () => 1)], $repo);

        self::assertNull($runner->lancer('a'));
        self::assertNotNull($runner->lancer('a', manuelle: true));
    }
}
