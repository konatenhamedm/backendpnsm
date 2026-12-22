<?php

namespace App\Planification\Domain\Repository;

use App\Planification\Domain\Entity\ExecutionTache;
use App\Planification\Domain\Entity\Tache;

interface TacheRepositoryInterface
{
    public function findOrCreate(string $code): Tache;

    public function derniereExecution(string $code): ?ExecutionTache;

    /**
     * @return list<ExecutionTache> les plus récentes d'abord
     */
    public function executions(string $code, int $limite): array;

    public function add(object $entite): void;

    public function flush(): void;
}
