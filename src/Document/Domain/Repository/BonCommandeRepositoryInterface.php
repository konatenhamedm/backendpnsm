<?php

namespace App\Document\Domain\Repository;

use App\Document\Domain\Entity\BonCommande;
use App\Document\Domain\Enum\StatutApprobation;
use Doctrine\ORM\Tools\Pagination\Paginator;

interface BonCommandeRepositoryInterface
{
    public function getById(int $id): BonCommande;

    /**
     * @param string $onglet toutes | a_signer
     */
    public function search(string $onglet, ?StatutApprobation $statut, ?string $terme, int $utilisateurId, bool $voitTout, int $offset, int $limit): Paginator;

    public function save(BonCommande $entite): void;
}
