<?php

namespace App\Annuaire\Domain\Repository;

use App\Annuaire\Domain\Entity\Organisme;
use Doctrine\ORM\Tools\Pagination\Paginator;

interface OrganismeRepositoryInterface
{
    /**
     * @throws \App\Shared\Domain\Exception\NotFoundException
     */
    public function getById(int $id): Organisme;

    /**
     * @return Paginator<Organisme>
     */
    public function search(?string $terme, ?string $type, bool $actifsSeulement, int $offset, int $limit): Paginator;

    public function findOneByNom(string $nom): ?Organisme;

    public function save(Organisme $organisme): void;
}
