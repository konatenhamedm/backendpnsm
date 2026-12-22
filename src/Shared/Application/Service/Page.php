<?php

namespace App\Shared\Application\Service;

use Doctrine\ORM\Tools\Pagination\Paginator;

/**
 * Résultat paginé : les éléments de la page et les informations de pagination.
 */
final readonly class Page
{
    /**
     * @param list<mixed> $items
     */
    public function __construct(
        public array $items,
        public int $page,
        public int $limit,
        public int $total,
    ) {
    }

    /**
     * @param callable(mixed): mixed $mapper transforme chaque entité en objet de réponse
     */
    public static function fromPaginator(Paginator $paginator, int $page, int $limit, callable $mapper): self
    {
        return new self(array_map($mapper, iterator_to_array($paginator, false)), $page, $limit, count($paginator));
    }

    /**
     * @return array{currentPage: int, itemsPerPage: int, totalItems: int, totalPages: int}
     */
    public function meta(): array
    {
        return [
            'currentPage' => $this->page,
            'itemsPerPage' => $this->limit,
            'totalItems' => $this->total,
            'totalPages' => max(1, (int) ceil($this->total / max(1, $this->limit))),
        ];
    }
}
