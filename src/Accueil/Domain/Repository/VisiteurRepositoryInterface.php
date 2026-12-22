<?php

namespace App\Accueil\Domain\Repository;

use App\Accueil\Domain\Entity\Visiteur;
use Doctrine\ORM\Tools\Pagination\Paginator;

interface VisiteurRepositoryInterface
{
    /**
     * @throws \App\Shared\Domain\Exception\NotFoundException
     */
    public function getById(int $id): Visiteur;

    /**
     * @param string $onglet jour | en_attente | presents | registre
     *
     * @return Paginator<Visiteur>
     */
    public function search(string $onglet, ?string $terme, ?\DateTimeImmutable $du, ?\DateTimeImmutable $au, int $offset, int $limit): Paginator;

    /**
     * Visiteurs arrivés dans la journée.
     *
     * @return list<Visiteur>
     */
    public function duJour(\DateTimeImmutable $jour): array;

    public function save(Visiteur $visiteur): void;
}
