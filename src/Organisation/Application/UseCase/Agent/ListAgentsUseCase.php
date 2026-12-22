<?php

namespace App\Organisation\Application\UseCase\Agent;

use App\Organisation\Application\DTO\Agent\AgentResponse;
use App\Organisation\Application\Service\PerimetreService;
use App\Organisation\Domain\Model\FiltreAgent;
use App\Organisation\Domain\Repository\AgentRepositoryInterface;
use App\Parametrage\Application\Service\ParametreCle;
use App\Parametrage\Application\Service\ParametreService;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Application\Service\Page;
use App\Shared\Application\Service\PageRequest;

class ListAgentsUseCase
{
    public function __construct(
        private readonly AgentRepositoryInterface $agents,
        private readonly PerimetreService $perimetre,
        private readonly ParametreService $parametres,
    ) {
    }

    public function execute(Utilisateur $acteur, PageRequest $pagination, FiltreAgent $filtre = new FiltreAgent()): Page
    {
        $portee = $this->perimetre->portee($acteur);
        $age = $this->parametres->getInt(ParametreCle::AGE_RETRAITE);

        return Page::fromPaginator(
            $this->agents->search($filtre, $portee->programme ? null : $portee->uniteIds, $portee->agentId, $pagination->offset(), $pagination->limit),
            $pagination->page,
            $pagination->limit,
            static fn ($agent) => AgentResponse::from($agent, $age),
        );
    }
}
