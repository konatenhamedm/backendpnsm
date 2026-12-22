<?php

namespace App\Document\Domain\Repository;

use App\Document\Domain\Entity\Document;
use Doctrine\ORM\Tools\Pagination\Paginator;

interface DocumentRepositoryInterface
{
    /**
     * @throws \App\Shared\Domain\Exception\NotFoundException
     */
    public function getById(int $id): Document;

    /**
     * @param list<int>|null $uniteIds   pôles dont les documents sont visibles (null : tous les documents)
     * @param bool           $direction  la Direction voit aussi les documents qui lui sont réservés
     *
     * @return Paginator<Document>
     */
    public function search(bool $modeles, ?string $categorie, ?string $terme, ?array $uniteIds, bool $direction, int $offset, int $limit): Paginator;

    public function save(Document $document): void;
}
