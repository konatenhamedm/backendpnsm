<?php

namespace App\Mission\Application\UseCase;

use App\Fichier\Domain\Entity\Fichier;
use App\Mission\Application\DTO\MissionDetailResponse;
use App\Mission\Application\DTO\MissionResponse;
use App\Mission\Application\Service\BarometreMissionService;
use App\Mission\Application\Service\MissionPresenter;
use App\Mission\Application\Service\MissionVisibiliteService;
use App\Mission\Domain\Enum\CategoriePiece;
use App\Mission\Domain\Model\FiltreMission;
use App\Mission\Domain\Repository\MissionRepositoryInterface;
use App\Security\Application\Service\DelegationService;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\RoleCode;
use App\Shared\Application\Service\Page;
use App\Shared\Application\Service\PageRequest;
use App\Shared\Domain\Exception\NotFoundException;

/**
 * Lecture : liste et calendrier (même filtre, du / au), fiche, pièces jointes, baromètre des rapports.
 */
class ConsulterMissionsUseCase
{
    public function __construct(
        private readonly MissionRepositoryInterface $missions,
        private readonly MissionVisibiliteService $visibilite,
        private readonly MissionPresenter $presenter,
        private readonly BarometreMissionService $barometre,
        private readonly DelegationService $delegations,
    ) {
    }

    public function lister(Utilisateur $acteur, PageRequest $pagination, FiltreMission $filtre): Page
    {
        return Page::fromPaginator(
            $this->missions->search($filtre, $this->visibilite->pour($acteur), $pagination->offset(), $pagination->limit),
            $pagination->page,
            $pagination->limit,
            MissionResponse::from(...),
        );
    }

    public function voir(int $id, Utilisateur $acteur): MissionDetailResponse
    {
        return $this->presenter->detail($this->missions->getVisible($id, $this->visibilite->pour($acteur)), $acteur);
    }

    public function piece(int $id, int $pieceId, Utilisateur $acteur): Fichier
    {
        foreach ($this->missions->getVisible($id, $this->visibilite->pour($acteur))->getPieces() as $piece) {
            $reserve = $piece->getCategorie() === CategoriePiece::JUSTIFICATIF
                && !$this->delegations->aUnDesRoles($acteur, [RoleCode::DAF, RoleCode::DIRECTEUR, RoleCode::ADJOINT, RoleCode::CONTROLEUR]);
            if ($piece->getId() === $pieceId && !$reserve) {
                return $piece->getFichier();
            }
        }

        throw new NotFoundException('Pièce de mission', $pieceId);
    }

    /**
     * @return array{total: array<string, int>, poles: list<array<string, mixed>>}
     */
    public function barometre(Utilisateur $acteur): array
    {
        return $this->barometre->calculer($this->visibilite->pour($acteur));
    }
}
