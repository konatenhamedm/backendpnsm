<?php

namespace App\Planification\Application\UseCase;

use App\Planification\Application\DTO\TacheResponse;
use App\Planification\Application\Service\TacheRunner;
use App\Planification\Domain\Repository\TacheRepositoryInterface;
use App\Security\Application\Service\AuditLogger;

/**
 * Administration › Tâches automatiques : état, lancement à la main, activation, journal.
 */
class TacheUseCase
{
    public function __construct(
        private readonly TacheRunner $runner,
        private readonly TacheRepositoryInterface $repository,
        private readonly AuditLogger $audit,
    ) {
    }

    /**
     * @return list<TacheResponse>
     */
    public function lister(): array
    {
        return array_values(array_map($this->reponse(...), $this->runner->taches()));
    }

    public function lancer(string $code): TacheResponse
    {
        $this->runner->lancer($code, true);
        $this->audit->log('tache.lancee', 'Tache', $code);

        return $this->reponse($this->runner->get($code));
    }

    public function activer(string $code, bool $actif): TacheResponse
    {
        $this->runner->activer($code, $actif);
        $this->audit->log($actif ? 'tache.activee' : 'tache.desactivee', 'Tache', $code);

        return $this->reponse($this->runner->get($code));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function executions(string $code): array
    {
        $this->runner->get($code);

        return array_map(TacheResponse::execution(...), $this->repository->executions($code, 50));
    }

    private function reponse(\App\Planification\Domain\Model\TacheAutomatique $tache): TacheResponse
    {
        $derniere = $this->repository->derniereExecution($tache->code());

        return new TacheResponse(
            $tache->code(), $tache->libelle(), $tache->frequence(), $this->runner->estActive($tache->code()),
            $derniere ? TacheResponse::execution($derniere) : null,
            $this->runner->prochaine($tache)->format(\DATE_ATOM),
        );
    }
}
