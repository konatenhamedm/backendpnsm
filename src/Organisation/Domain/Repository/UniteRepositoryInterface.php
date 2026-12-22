<?php

namespace App\Organisation\Domain\Repository;

use App\Organisation\Domain\Entity\Unite;

interface UniteRepositoryInterface
{
    /**
     * @throws \App\Shared\Domain\Exception\NotFoundException
     */
    public function getById(int $id): Unite;

    public function findOneByCode(string $code): ?Unite;

    /**
     * @return list<Unite>
     */
    public function findAllOrdered(): array;

    public function save(Unite $unite): void;
}
