<?php

namespace App\Parametrage\Domain\Repository;

use App\Parametrage\Domain\Entity\JourFerie;

interface JourFerieRepositoryInterface
{
    public function getById(int $id): JourFerie;

    public function existsOn(\DateTimeImmutable $date): bool;

    /**
     * @return list<JourFerie>
     */
    public function findAllOrdered(): array;

    public function save(JourFerie $jourFerie): void;

    public function remove(JourFerie $jourFerie): void;
}
