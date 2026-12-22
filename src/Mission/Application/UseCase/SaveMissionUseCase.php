<?php

namespace App\Mission\Application\UseCase;

use App\Mission\Application\DTO\MissionDetailResponse;
use App\Mission\Application\DTO\SaveMissionRequest;
use App\Mission\Application\Service\MissionPresenter;
use App\Mission\Application\Service\MissionVisibiliteService;
use App\Mission\Domain\Entity\Mission;
use App\Mission\Domain\Enum\StatutMission;
use App\Mission\Domain\Repository\MissionRepositoryInterface;
use App\Parametrage\Application\Service\ReferentielService;
use App\Parametrage\Domain\Enum\CodeReferentiel;
use App\Organisation\Domain\Repository\AgentRepositoryInterface;
use App\Security\Application\Service\AuditLogger;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Application\Service\NumerotationService;
use App\Shared\Domain\Enum\TypeReference;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\ForbiddenException;

/**
 * Crée la demande de mission (id null) ou la modifie tant qu'elle est en brouillon. Le pôle demandeur est celui du demandeur.
 */
class SaveMissionUseCase
{
    public function __construct(
        private readonly MissionRepositoryInterface $missions,
        private readonly AgentRepositoryInterface $agents,
        private readonly NumerotationService $numerotation,
        private readonly MissionVisibiliteService $visibilite,
        private readonly MissionPresenter $presenter,
        private readonly ReferentielService $referentiels,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(?int $id, SaveMissionRequest $d, Utilisateur $acteur): MissionDetailResponse
    {
        if ($id === null) {
            $unite = $this->agents->findOneByCompte($acteur)?->getUnite()
                ?? throw new DomainException('Votre compte n\'est rattaché à aucun dossier agent : impossible de demander une mission.', 422);
            $mission = new Mission($this->numerotation->prochaine(TypeReference::ORDRE_MISSION), $unite, $acteur);
        } else {
            $mission = $this->missions->getVisible($id, $this->visibilite->pour($acteur));
            if ($mission->getStatut() !== StatutMission::BROUILLON) {
                throw new DomainException('Seul un brouillon de mission se modifie.', 409);
            }
            if ($mission->getCreateur() !== $acteur) {
                throw new ForbiddenException('Seul le demandeur modifie son brouillon.');
            }
        }

        $d->pilier === null || $d->pilier === $mission->getPilier() || $this->referentiels->exiger(CodeReferentiel::PILIER_STRATEGIQUE, $d->pilier);
        $mission->decrire($d->type, $d->objet, $d->lieu, $d->dateDebut->setTime(0, 0), $d->dateFin->setTime(0, 0), $d->organisateur, $d->financeur, $d->vehicule, $d->budget, $d->pilier ?: null);
        $mission->composerEquipe($this->equipe($d));

        $this->missions->save($mission);
        $this->audit->log($id === null ? 'mission.creee' : 'mission.modifiee', 'Mission', $mission->getId(), ['reference' => $mission->getReference()]);

        return $this->presenter->detail($mission, $acteur);
    }

    /**
     * @return list<array{0: \App\Organisation\Domain\Entity\Agent, 1: string, 2: bool}>
     */
    private function equipe(SaveMissionRequest $d): array
    {
        $vus = [];
        foreach ($d->equipe as $membre) {
            if (\in_array($membre->agentId, $vus, true)) {
                throw new DomainException('Un agent ne figure qu\'une fois dans l\'équipe.', 422);
            }
            $vus[] = $membre->agentId;
        }

        return array_map(fn ($m) => [$this->agents->getById((int) $m->agentId), $m->qualite, $m->chef], $d->equipe);
    }
}
