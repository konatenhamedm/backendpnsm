<?php

namespace App\Personnel\Domain\Repository;

use App\Personnel\Domain\Entity\Stage;
use App\Personnel\Domain\Enum\StatutStage;
use Doctrine\ORM\Tools\Pagination\Paginator;

interface StageRepositoryInterface
{
    /**
     * @throws \App\Shared\Domain\Exception\NotFoundException
     */
    public function getById(int $id): Stage;

    /**
     * @param list<int>|null $uniteIds null = tout le programme
     *
     * @return Paginator<Stage>
     */
    public function search(?string $terme, ?StatutStage $statut, ?int $uniteId, ?array $uniteIds, ?int $compteId, int $offset, int $limit): Paginator;

    /**
     * Stages encore ouverts dont la date de fin est passée.
     *
     * @return list<Stage>
     */
    public function findATerme(\DateTimeImmutable $jour): array;

    public function save(Stage $stage): void;
}
