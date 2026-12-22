<?php

namespace App\Mission\Application\UseCase;

use App\Fichier\Domain\Repository\FichierRepositoryInterface;
use App\Mission\Application\DTO\MissionDetailResponse;
use App\Mission\Application\DTO\PieceRequest;
use App\Mission\Application\DTO\RapportRequest;
use App\Mission\Application\Service\MissionActionService;
use App\Mission\Application\Service\MissionNotifier;
use App\Mission\Application\Service\MissionPresenter;
use App\Mission\Application\Service\MissionVisibiliteService;
use App\Mission\Domain\Entity\Mission;
use App\Mission\Domain\Entity\MissionPiece;
use App\Mission\Domain\Enum\CategoriePiece;
use App\Mission\Domain\Enum\StatutMission;
use App\Mission\Domain\Repository\MissionRepositoryInterface;
use App\Security\Application\Service\AuditLogger;
use App\Security\Application\Service\DelegationService;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\RoleCode;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\ForbiddenException;

/**
 * Actions sur une mission : circuit (soumettre, valider, signer…), rapport du chef de mission, photos et justificatifs.
 */
class ActionMissionUseCase
{
    public function __construct(
        private readonly MissionRepositoryInterface $missions,
        private readonly FichierRepositoryInterface $fichiers,
        private readonly MissionVisibiliteService $visibilite,
        private readonly MissionActionService $actions,
        private readonly MissionNotifier $notifier,
        private readonly DelegationService $delegations,
        private readonly MissionPresenter $presenter,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(int $id, string $action, Utilisateur $acteur, ?string $motif): MissionDetailResponse
    {
        $mission = $this->charger($id, $acteur);
        $this->actions->executer($mission, $action, $acteur, $motif);

        return $this->enregistrer($mission, 'mission.' . $action, $acteur);
    }

    public function deposerRapport(int $id, RapportRequest $d, Utilisateur $acteur): MissionDetailResponse
    {
        $mission = $this->charger($id, $acteur);
        if ($mission->getStatut() !== StatutMission::TERMINEE || $mission->getRapportDeposeAt() !== null) {
            throw new DomainException('Le rapport se dépose une fois la mission terminée, tant qu\'il n\'a pas été déposé.', 409);
        }
        if (!$this->actions->estChef($mission, $acteur)) {
            throw new ForbiddenException('Seul le chef de mission dépose le rapport.');
        }

        $mission->deposerRapport($d->corps);
        $this->notifier->rapportDepose($mission, $acteur);

        return $this->enregistrer($mission, 'mission.rapport_depose', $acteur);
    }

    public function ajouterPiece(int $id, PieceRequest $d, Utilisateur $acteur): MissionDetailResponse
    {
        $mission = $this->charger($id, $acteur);
        if (!$mission->getStatut()->ordreSigne()) {
            throw new DomainException('Les pièces se joignent une fois l\'ordre de mission signé.', 409);
        }
        $autorise = $d->categorie === CategoriePiece::JUSTIFICATIF
            ? $this->delegations->aUnDesRoles($acteur, [RoleCode::DAF])
            : $this->actions->estMembre($mission, $acteur) && $mission->getStatut() !== StatutMission::CLOTUREE;
        if (!$autorise) {
            throw new ForbiddenException($d->categorie === CategoriePiece::JUSTIFICATIF ? 'Les justificatifs sont réservés à la DAF.' : 'Seuls les membres de l\'équipe ajoutent des photos.');
        }

        $mission->ajouterPiece(new MissionPiece($mission, $this->fichiers->getByUuid($d->fichierId), $d->categorie, $d->legende));

        return $this->enregistrer($mission, 'mission.piece_ajoutee', $acteur);
    }

    private function charger(int $id, Utilisateur $acteur): Mission
    {
        return $this->missions->getVisible($id, $this->visibilite->pour($acteur));
    }

    private function enregistrer(Mission $mission, string $action, Utilisateur $acteur): MissionDetailResponse
    {
        $this->missions->save($mission);
        $this->audit->log($action, 'Mission', $mission->getId(), ['reference' => $mission->getReference(), 'statut' => $mission->getEtape()]);

        return $this->presenter->detail($mission, $acteur);
    }
}
