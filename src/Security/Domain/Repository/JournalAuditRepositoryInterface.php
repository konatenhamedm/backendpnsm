<?php

namespace App\Security\Domain\Repository;

use App\Security\Domain\Entity\JournalAudit;
use Doctrine\ORM\Tools\Pagination\Paginator;

interface JournalAuditRepositoryInterface
{
    public function search(?string $terme, ?string $utilisateur, int $offset, int $limit): Paginator;

    public function save(JournalAudit $ligne): void;
}
