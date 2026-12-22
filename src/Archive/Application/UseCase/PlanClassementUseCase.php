<?php

namespace App\Archive\Application\UseCase;

use App\Archive\Application\DTO\SaveRubriqueRequest;
use App\Archive\Application\Service\ArchivePresenter;
use App\Archive\Domain\Entity\Rubrique;
use App\Archive\Domain\Repository\ArchiveRepositoryInterface;
use App\Security\Application\Service\AuditLogger;
use App\Shared\Domain\Exception\DomainException;

/**
 * Plan de classement : rubriques et sous-rubriques, jamais supprimées, seulement désactivées.
 */
class PlanClassementUseCase
{
    public function __construct(
        private readonly ArchiveRepositoryInterface $archives,
        private readonly ArchivePresenter $presenter,
        private readonly AuditLogger $audit,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function lister(): array
    {
        $rubriques = $this->archives->rubriques();
        usort($rubriques, static fn (Rubrique $a, Rubrique $b) => strnatcmp($a->getCode(), $b->getCode()));

        return array_map($this->presenter->rubrique(...), $rubriques);
    }

    /**
     * @return array<string, mixed>
     */
    public function creer(SaveRubriqueRequest $d): array
    {
        $this->archives->findRubriqueParCode($d->code) === null || throw new DomainException('Ce code de rubrique existe déjà.', 409);
        $parent = null;
        if (str_contains($d->code, '.')) {
            $codeParent = substr($d->code, 0, (int) strrpos($d->code, '.'));
            $parent = $this->archives->findRubriqueParCode($codeParent) ?? throw new DomainException(sprintf('La rubrique parente « %s » n\'existe pas.', $codeParent), 422);
        }
        $rubrique = new Rubrique($d->code, $d->intitule, $parent, $d->dureeAns);
        $this->archives->saveRubrique($rubrique);
        $this->audit->log('archive.rubrique_creee', 'Rubrique', $rubrique->getId(), ['code' => $d->code]);

        return $this->presenter->rubrique($rubrique);
    }

    /**
     * Le code d'une rubrique ne change pas : on modifie l'intitulé, la durée ou l'état.
     *
     * @return array<string, mixed>
     */
    public function modifier(int $id, SaveRubriqueRequest $d): array
    {
        $rubrique = $this->archives->getRubrique($id)->modifier($d->intitule, $d->dureeAns, $d->actif);
        $this->archives->saveRubrique($rubrique);
        $this->audit->log('archive.rubrique_modifiee', 'Rubrique', $id, ['code' => $rubrique->getCode()]);

        return $this->presenter->rubrique($rubrique);
    }
}
