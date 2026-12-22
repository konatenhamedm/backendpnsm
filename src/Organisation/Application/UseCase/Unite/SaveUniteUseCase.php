<?php

namespace App\Organisation\Application\UseCase\Unite;

use App\Organisation\Application\DTO\Unite\SaveUniteRequest;
use App\Organisation\Application\DTO\Unite\UniteResponse;
use App\Organisation\Application\Service\ResponsablePoleService;
use App\Organisation\Domain\Entity\Unite;
use App\Organisation\Domain\Repository\AgentRepositoryInterface;
use App\Organisation\Domain\Repository\UniteRepositoryInterface;
use App\Security\Application\Service\AuditLogger;
use App\Shared\Domain\Exception\DomainException;

/**
 * Crée une unité (id null) ou modifie une unité existante. Le code d'une unité ne change pas.
 */
class SaveUniteUseCase
{
    public function __construct(
        private readonly UniteRepositoryInterface $unites,
        private readonly AgentRepositoryInterface $agents,
        private readonly ResponsablePoleService $responsables,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(?int $id, SaveUniteRequest $demande): UniteResponse
    {
        $responsable = $demande->responsableId !== null ? $this->agents->getById($demande->responsableId) : null;

        if ($id === null && $this->unites->findOneByCode($demande->code) !== null) {
            throw new DomainException('Une unité existe déjà avec ce code.', 409);
        }

        $unite = $id === null
            ? new Unite($demande->code, $demande->nom, $demande->type, $demande->site)
            : $this->unites->getById($id);
        $ancien = $unite->getResponsable();
        $unite->modifier($demande->nom, $demande->type, $demande->site, $responsable);

        $this->unites->save($unite);
        $this->responsables->synchroniser($unite, $ancien, $responsable);
        $this->audit->log($id === null ? 'unite.creee' : 'unite.modifiee', 'Unite', $unite->getId(), ['code' => $unite->getCode()]);

        return UniteResponse::from($unite);
    }
}
