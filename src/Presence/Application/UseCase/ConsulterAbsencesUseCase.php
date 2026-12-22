<?php

namespace App\Presence\Application\UseCase;

use App\Circuit\Application\Service\CircuitEngine;
use App\Fichier\Domain\Entity\Fichier;
use App\Organisation\Application\Service\PerimetreService;
use App\Organisation\Domain\Repository\AgentRepositoryInterface;
use App\Presence\Application\DTO\AbsenceResponse;
use App\Presence\Application\Service\AbsenceActionService;
use App\Presence\Application\Service\PointageService;
use App\Presence\Application\Service\SoldeCongesService;
use App\Presence\Domain\Entity\Absence;
use App\Presence\Domain\Model\FiltreAbsence;
use App\Presence\Domain\Repository\AbsenceRepositoryInterface;
use App\Presence\Domain\Repository\PointageRepositoryInterface;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Application\Service\Page;
use App\Shared\Application\Service\PageRequest;
use App\Shared\Domain\Exception\ForbiddenException;
use App\Shared\Domain\Exception\NotFoundException;

/**
 * Lecture : demandes (mes demandes, à traiter, toutes), justificatif, solde de l'agent.
 * Un agent ne voit que ses demandes ; un responsable, celles de ses pôles ; la direction et les RH, toutes.
 */
class ConsulterAbsencesUseCase
{
    public function __construct(
        private readonly AbsenceRepositoryInterface $absences,
        private readonly AbsenceActionService $actions,
        private readonly PerimetreService $perimetre,
        private readonly CircuitEngine $engine,
        private readonly AgentRepositoryInterface $agents,
        private readonly PointageRepositoryInterface $pointages,
        private readonly PointageService $pointageService,
        private readonly SoldeCongesService $solde,
    ) {
    }

    public function lister(Utilisateur $acteur, PageRequest $pagination, FiltreAbsence $filtre): Page
    {
        $portee = $this->perimetre->portee($acteur);
        $paginator = $this->absences->search(
            $filtre, (int) $acteur->getId(), $portee->agentId, $portee->programme ? null : $portee->uniteIds,
            $this->engine->etapesActionnables('absence', $acteur), $pagination->offset(), $pagination->limit,
        );

        return Page::fromPaginator($paginator, $pagination->page, $pagination->limit, static fn (Absence $a) => AbsenceResponse::from($a));
    }

    public function voir(int $id, Utilisateur $acteur): AbsenceResponse
    {
        $absence = $this->visible($id, $acteur);

        return AbsenceResponse::from($absence, $this->actions->disponibles($absence, $acteur));
    }

    public function justificatif(int $id, Utilisateur $acteur): Fichier
    {
        $absence = $this->visible($id, $acteur);
        $this->actions->peutVoirJustificatif($absence, $acteur) || throw new ForbiddenException('Justificatif confidentiel.');

        return $absence->getJustificatif() ?? throw new NotFoundException('Justificatif', $id);
    }

    /**
     * Pointage du jour, statut et solde de congés du compte connecté.
     *
     * @return array<string, mixed>
     */
    public function moi(Utilisateur $acteur, ?int $annee = null): array
    {
        $agent = $this->agents->findOneByCompte($acteur);
        $maintenant = new \DateTimeImmutable();
        $pointage = $agent !== null ? $this->pointages->findOneDuJour($agent, $maintenant) : null;

        return [
            'agentId' => $agent?->getId(),
            'pointage' => $pointage === null ? null : [
                'arrivee' => $pointage->getArriveeAt()->format('H:i'), 'depart' => $pointage->getDepartAt()?->format('H:i'),
                'mode' => $pointage->getMode()->value, 'enRetard' => $this->pointageService->enRetard($pointage),
            ],
            'solde' => $agent !== null ? $this->solde->pour($agent, $annee ?? (int) $maintenant->format('Y')) : null,
        ];
    }

    public function visible(int $id, Utilisateur $acteur): Absence
    {
        $absence = $this->absences->getById($id);
        $portee = $this->perimetre->portee($acteur);
        $visible = $absence->getCreateur() === $acteur
            || $absence->getAgent()->getId() === $portee->agentId
            || $portee->couvreUnite($absence->getAgent()->getUnite()->getId());

        return $visible ? $absence : throw new NotFoundException('Demande d\'absence', $id);
    }
}
