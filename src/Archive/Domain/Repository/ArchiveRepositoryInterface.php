<?php

namespace App\Archive\Domain\Repository;

use App\Archive\Domain\Entity\Archive;
use App\Archive\Domain\Entity\Rubrique;
use App\Archive\Domain\Enum\AccesArchive;
use App\Archive\Domain\Enum\StatutArchive;
use App\Archive\Domain\Enum\TypeDossier;
use Doctrine\ORM\Tools\Pagination\Paginator;

interface ArchiveRepositoryInterface
{
    /**
     * @throws \App\Shared\Domain\Exception\NotFoundException
     */
    public function getById(int $id): Archive;

    /**
     * Recherche en plein texte : référence, titre, contenu indexé, lot.
     *
     * @return Paginator<Archive>
     */
    public function search(?string $terme, ?StatutArchive $statut, ?TypeDossier $type, ?AccesArchive $acces, ?int $rubriqueId, int $offset, int $limit): Paginator;

    /**
     * Archives classées dont la durée de conservation est atteinte.
     *
     * @return list<Archive>
     */
    public function findEcheancesDepassees(\DateTimeImmutable $jour): array;

    public function save(Archive $archive): void;

    /**
     * @throws \App\Shared\Domain\Exception\NotFoundException
     */
    public function getRubrique(int $id): Rubrique;

    public function findRubriqueParCode(string $code): ?Rubrique;

    /**
     * @return list<Rubrique>
     */
    public function rubriques(): array;

    public function saveRubrique(Rubrique $rubrique): void;
}
