<?php

namespace App\Annuaire\Application\UseCase;

use App\Annuaire\Application\DTO\OrganismeResponse;
use App\Annuaire\Domain\Entity\Organisme;
use App\Annuaire\Domain\Repository\OrganismeRepositoryInterface;
use App\Parametrage\Application\Service\ReferentielService;
use App\Parametrage\Domain\Enum\CodeReferentiel;
use App\Shared\Application\Service\Page;
use App\Shared\Application\Service\PageRequest;

class ConsulterAnnuaireUseCase
{
    public function __construct(
        private readonly OrganismeRepositoryInterface $organismes,
        private readonly ReferentielService $referentiels,
    ) {
    }

    public function lister(PageRequest $page, ?string $terme, ?string $type, bool $inclureInactifs): Page
    {
        $resultat = $this->organismes->search($terme, $type, !$inclureInactifs, $page->offset(), $page->limit);

        return Page::fromPaginator($resultat, $page->page, $page->limit, fn (Organisme $o) => $this->reponse($o));
    }

    public function reponse(Organisme $o): OrganismeResponse
    {
        return OrganismeResponse::from($o, $this->referentiels->libelle(CodeReferentiel::TYPE_ORGANISATION, $o->getType()));
    }
}
