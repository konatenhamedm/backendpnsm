<?php

namespace App\Guichet\Domain\Repository;

use App\Guichet\Domain\Entity\Demande;
use App\Guichet\Domain\Entity\Echange;

interface EchangeRepositoryInterface
{
    /**
     * @return list<Echange> du plus ancien au plus récent
     */
    public function findByDemande(Demande $demande): array;

    /** Messages du public envoyés depuis la dernière intervention d'un agent. */
    public function compterPublicsSansReponse(Demande $demande): int;

    public function save(Echange $echange): void;
}
