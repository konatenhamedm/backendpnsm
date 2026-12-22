<?php

namespace App\Organisation\Domain\Model;

use App\Organisation\Domain\Enum\Site;
use App\Organisation\Domain\Enum\StatutAgent;

/**
 * Critères de la liste du personnel : recherche, unité, statut, catégorie, site.
 */
final readonly class FiltreAgent
{
    public function __construct(
        public ?string $terme = null,
        public ?int $uniteId = null,
        public ?StatutAgent $statut = null,
        public ?string $categorie = null,
        public ?Site $site = null,
    ) {
    }
}
