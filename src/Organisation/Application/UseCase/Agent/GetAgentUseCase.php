<?php

namespace App\Organisation\Application\UseCase\Agent;

use App\Organisation\Application\DTO\Agent\AgentResponse;
use App\Organisation\Application\Service\PerimetreService;
use App\Organisation\Domain\Repository\AgentRepositoryInterface;
use App\Parametrage\Application\Service\ParametreCle;
use App\Parametrage\Application\Service\ParametreService;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Exception\ForbiddenException;
use App\Shared\Domain\Exception\NotFoundException;

class GetAgentUseCase
{
    public function __construct(
        private readonly AgentRepositoryInterface $agents,
        private readonly PerimetreService $perimetre,
        private readonly ParametreService $parametres,
    ) {
    }

    public function execute(Utilisateur $acteur, int $id): AgentResponse
    {
        $agent = $this->agents->getById($id);
        $portee = $this->perimetre->portee($acteur);
        if (!$portee->couvreUnite($agent->getUnite()->getId()) && $portee->agentId !== $agent->getId()) {
            throw new ForbiddenException('Ce dossier ne fait pas partie de votre périmètre.');
        }

        return AgentResponse::from($agent, $this->parametres->getInt(ParametreCle::AGE_RETRAITE));
    }

    /**
     * « Mon dossier » : la fiche de l'agent lié au compte connecté.
     */
    public function executeMonDossier(Utilisateur $acteur): AgentResponse
    {
        $agent = $this->agents->findOneByCompte($acteur) ?? throw new NotFoundException('Dossier agent du compte', (int) $acteur->getId());

        return AgentResponse::from($agent, $this->parametres->getInt(ParametreCle::AGE_RETRAITE));
    }
}
