<?php

namespace App\Security\Domain\Repository;

use App\Security\Domain\Entity\Utilisateur;
use Doctrine\ORM\Tools\Pagination\Paginator;

interface UtilisateurRepositoryInterface
{
    /**
     * @throws \App\Shared\Domain\Exception\NotFoundException
     */
    public function getById(int $id): Utilisateur;

    public function findOneByEmail(string $email): ?Utilisateur;

    public function search(?string $terme, int $offset, int $limit): Paginator;

    /**
     * Comptes actifs ayant l'un de ces rôles aujourd'hui.
     *
     * @param list<\App\Security\Domain\Enum\RoleCode> $codes
     *
     * @return list<Utilisateur>
     */
    public function findActifsParRoles(array $codes): array;

    public function save(Utilisateur $utilisateur): void;
}
