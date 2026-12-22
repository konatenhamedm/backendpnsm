<?php

namespace App\Courrier\Application\UseCase;

use App\Courrier\Application\DTO\CourrierDetailResponse;
use App\Courrier\Application\Service\CourrierPresenter;
use App\Courrier\Application\Service\VisibiliteService;
use App\Courrier\Domain\Repository\CourrierRepositoryInterface;
use App\Fichier\Domain\Entity\Fichier;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Exception\NotFoundException;

class GetCourrierUseCase
{
    public function __construct(
        private readonly CourrierRepositoryInterface $courriers,
        private readonly VisibiliteService $visibilite,
        private readonly CourrierPresenter $presenter,
    ) {
    }

    public function execute(int $id, Utilisateur $acteur): CourrierDetailResponse
    {
        return $this->presenter->detail($this->courriers->getVisible($id, $this->visibilite->pour($acteur)), $acteur);
    }

    /**
     * Scan du courrier, servi seulement à ceux qui ont le droit de voir le courrier.
     */
    public function scan(int $id, Utilisateur $acteur): Fichier
    {
        return $this->courriers->getVisible($id, $this->visibilite->pour($acteur))->getScan()
            ?? throw new NotFoundException('Scan du courrier', $id);
    }
}
