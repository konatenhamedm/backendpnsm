<?php

namespace App\Courrier\Domain\Repository;

use App\Courrier\Domain\Entity\ModeleCourrier;
use App\Security\Domain\Entity\Utilisateur;

interface ModeleCourrierRepositoryInterface
{
    /**
     * @throws \App\Shared\Domain\Exception\NotFoundException
     */
    public function getById(int $id): ModeleCourrier;

    /**
     * Modèles personnels du compte et modèles partagés, éventuellement pour un seul usage.
     *
     * @return list<ModeleCourrier>
     */
    public function visiblesPour(Utilisateur $acteur, ?string $usage): array;

    public function save(ModeleCourrier $modele): void;

    public function remove(ModeleCourrier $modele): void;
}
