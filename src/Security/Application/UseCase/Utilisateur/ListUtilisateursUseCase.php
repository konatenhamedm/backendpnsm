<?php

namespace App\Security\Application\UseCase\Utilisateur;

use App\Security\Application\DTO\Utilisateur\UtilisateurResponse;
use App\Security\Domain\Repository\UtilisateurRepositoryInterface;
use App\Shared\Application\Service\Page;
use App\Shared\Application\Service\PageRequest;

class ListUtilisateursUseCase
{
    public function __construct(private readonly UtilisateurRepositoryInterface $utilisateurs)
    {
    }

    public function execute(PageRequest $pagination, ?string $terme = null): Page
    {
        $resultat = $this->utilisateurs->search($terme, $pagination->offset(), $pagination->limit);

        return Page::fromPaginator($resultat, $pagination->page, $pagination->limit, UtilisateurResponse::from(...));
    }
}
