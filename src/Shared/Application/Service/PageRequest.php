<?php

namespace App\Shared\Application\Service;

use Symfony\Component\HttpFoundation\Request;

/**
 * Paramètres de pagination lus dans la requête (?page=1&limit=20).
 */
final readonly class PageRequest
{
    private const MAX_LIMIT = 100;

    public function __construct(public int $page = 1, public int $limit = 20)
    {
    }

    public static function fromRequest(Request $request): self
    {
        return new self(
            max(1, $request->query->getInt('page', 1)),
            min(self::MAX_LIMIT, max(1, $request->query->getInt('limit', 20))),
        );
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->limit;
    }
}
