<?php

namespace App\Security\Application\UseCase\Audit;

use App\Security\Application\DTO\Audit\JournalAuditResponse;
use App\Security\Domain\Repository\JournalAuditRepositoryInterface;
use App\Shared\Application\Service\Page;
use App\Shared\Application\Service\PageRequest;

class ListJournalAuditUseCase
{
    public function __construct(private readonly JournalAuditRepositoryInterface $journal)
    {
    }

    public function execute(PageRequest $pagination, ?string $terme = null, ?string $utilisateur = null): Page
    {
        $resultat = $this->journal->search($terme, $utilisateur, $pagination->offset(), $pagination->limit);

        return Page::fromPaginator($resultat, $pagination->page, $pagination->limit, JournalAuditResponse::from(...));
    }
}
