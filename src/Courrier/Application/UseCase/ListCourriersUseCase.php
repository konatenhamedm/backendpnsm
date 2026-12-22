<?php

namespace App\Courrier\Application\UseCase;

use App\Circuit\Application\Service\CircuitEngine;
use App\Courrier\Application\Service\CourrierPresenter;
use App\Courrier\Application\Service\VisibiliteService;
use App\Courrier\Domain\Circuit\CourrierArriveeCircuit;
use App\Courrier\Domain\Circuit\CourrierDepartCircuit;
use App\Courrier\Domain\Model\FiltreCourrier;
use App\Courrier\Domain\Repository\CourrierRepositoryInterface;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Application\Service\Page;
use App\Shared\Application\Service\PageRequest;

class ListCourriersUseCase
{
    public function __construct(
        private readonly CourrierRepositoryInterface $courriers,
        private readonly VisibiliteService $visibilite,
        private readonly CircuitEngine $engine,
        private readonly CourrierPresenter $presenter,
    ) {
    }

    public function execute(Utilisateur $acteur, PageRequest $pagination, FiltreCourrier $filtre): Page
    {
        $filtre = new FiltreCourrier(
            $filtre->onglet, $filtre->statut, $filtre->priorite, $filtre->source, $filtre->terme, $filtre->du, $filtre->au, $filtre->uniteId,
            $this->engine->etapesActionnables(CourrierArriveeCircuit::CODE, $acteur),
            $this->engine->etapesActionnables(CourrierDepartCircuit::CODE, $acteur),
        );

        return Page::fromPaginator(
            $this->courriers->search($filtre, $this->visibilite->pour($acteur), $pagination->offset(), $pagination->limit),
            $pagination->page,
            $pagination->limit,
            $this->presenter->resume(...),
        );
    }
}
