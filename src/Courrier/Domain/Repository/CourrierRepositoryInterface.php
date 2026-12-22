<?php

namespace App\Courrier\Domain\Repository;

use App\Courrier\Domain\Entity\Courrier;
use App\Courrier\Domain\Model\FiltreCourrier;
use App\Courrier\Domain\Model\VisibiliteCourrier;
use Doctrine\ORM\Tools\Pagination\Paginator;

interface CourrierRepositoryInterface
{
    /**
     * Un courrier hors de la visibilité du compte est traité comme inexistant.
     *
     * @throws \App\Shared\Domain\Exception\NotFoundException
     */
    public function getVisible(int $id, VisibiliteCourrier $visibilite): Courrier;

    public function search(FiltreCourrier $filtre, VisibiliteCourrier $visibilite, int $offset, int $limit): Paginator;

    /**
     * Courriers arrivés non terminés qui ont une échéance (pour les tâches de suivi des délais).
     *
     * @return list<Courrier>
     */
    public function findAvecEcheanceEnCours(): array;

    public function save(Courrier $courrier): void;
}
