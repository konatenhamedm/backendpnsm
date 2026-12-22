<?php

namespace App\Security\Domain\Repository;

use App\Security\Domain\Entity\Delegation;
use App\Security\Domain\Entity\Utilisateur;

interface DelegationRepositoryInterface
{
    /**
     * @throws \App\Shared\Domain\Exception\NotFoundException
     */
    public function getById(int $id): Delegation;

    /**
     * Délégations non révoquées, en cours ou à venir, où le compte est délégant ou délégué.
     *
     * @return list<Delegation>
     */
    public function findOuvertesPour(Utilisateur $utilisateur): array;

    /**
     * Délégations dont le compte est le délégué (révoquées exclues, période non filtrée).
     *
     * @return list<Delegation>
     */
    public function findPourDelegue(Utilisateur $delegue): array;

    /**
     * Délégations non révoquées consenties par ces comptes.
     *
     * @param list<Utilisateur> $delegants
     *
     * @return list<Delegation>
     */
    public function findParDelegants(array $delegants): array;

    public function save(Delegation $delegation): void;
}
