<?php

namespace App\Planification\Application\Service;

use App\Planification\Domain\Entity\ExecutionTache;
use App\Planification\Domain\Model\TacheAutomatique;
use App\Planification\Domain\Repository\TacheRepositoryInterface;
use App\Shared\Domain\Exception\NotFoundException;
use Cron\CronExpression;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Exécute les tâches, journalise chaque passage et tient leur état (active, dernière et prochaine exécution).
 * Une tâche en échec n'arrête jamais les autres.
 */
class TacheRunner
{
    public const FUSEAU = 'Africa/Abidjan';

    /** @var array<string, TacheAutomatique> */
    private array $taches = [];

    /**
     * @param iterable<TacheAutomatique> $taches
     */
    public function __construct(
        #[AutowireIterator('app.tache')] iterable $taches,
        private readonly TacheRepositoryInterface $repository,
    ) {
        foreach ($taches as $tache) {
            $this->taches[$tache->code()] = $tache;
        }
    }

    /**
     * @return array<string, TacheAutomatique>
     */
    public function taches(): array
    {
        return $this->taches;
    }

    public function get(string $code): TacheAutomatique
    {
        return $this->taches[$code] ?? throw new NotFoundException('Tâche', $code);
    }

    public function estActive(string $code): bool
    {
        return $this->repository->findOrCreate($this->get($code)->code())->isActif();
    }

    public function activer(string $code, bool $actif): void
    {
        $this->repository->findOrCreate($this->get($code)->code())->activer($actif);
        $this->repository->flush();
    }

    /**
     * Lance une tâche. À heure fixe, une tâche désactivée est ignorée (null) ; à la main, elle s'exécute toujours.
     */
    public function lancer(string $code, bool $manuelle = false): ?ExecutionTache
    {
        $tache = $this->get($code);
        if (!$manuelle && !$this->estActive($code)) {
            return null;
        }

        $execution = new ExecutionTache($code, $manuelle);
        try {
            $execution->terminer($tache->executer());
        } catch (\Throwable $e) {
            $execution->echouer($e->getMessage());
        }
        $this->repository->add($execution);
        $this->repository->flush();

        return $execution;
    }

    public function prochaine(TacheAutomatique $tache): \DateTimeImmutable
    {
        return \DateTimeImmutable::createFromInterface(
            (new CronExpression($tache->frequence()))->getNextRunDate('now', 0, false, self::FUSEAU),
        );
    }
}
