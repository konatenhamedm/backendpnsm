<?php

namespace App\Parametrage\Application\UseCase;

use App\Parametrage\Application\DTO\ParametreResponse;
use App\Parametrage\Application\Service\ParametreCle;
use App\Parametrage\Application\Service\ParametreService;
use App\Parametrage\Domain\Repository\ParametreRepositoryInterface;
use App\Security\Application\Service\AuditLogger;
use App\Shared\Domain\Exception\DomainException;

/**
 * Lecture et modification des réglages généraux de la plateforme.
 */
class ParametreUseCase
{
    public function __construct(
        private readonly ParametreRepositoryInterface $repository,
        private readonly ParametreService $parametres,
        private readonly AuditLogger $audit,
    ) {
    }

    /**
     * @return list<ParametreResponse>
     */
    public function lister(): array
    {
        return array_map(ParametreResponse::from(...), $this->repository->findAllOrdered());
    }

    public function modifier(string $cle, string $valeur): ParametreResponse
    {
        $parametre = ParametreCle::tryFrom($cle) ?? throw new DomainException(sprintf('Paramètre inconnu : %s.', $cle), 404);
        if (!$parametre->estValide($valeur)) {
            throw new DomainException(sprintf('Valeur invalide pour « %s ».', $cle), 422);
        }

        $modifie = $this->parametres->set($parametre, $valeur);
        $this->audit->log('parametre.modifie', 'Parametre', $cle, ['valeur' => $valeur]);

        return ParametreResponse::from($modifie);
    }
}
