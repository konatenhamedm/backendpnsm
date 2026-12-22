<?php

namespace App\Document\Domain\Repository;

use App\Document\Domain\Entity\Attestation;
use App\Document\Domain\Enum\StatutApprobation;
use Doctrine\ORM\Tools\Pagination\Paginator;

interface AttestationRepositoryInterface
{
    public function getById(int $id): Attestation;

    /**
     * @param string $onglet toutes | a_signer
     */
    public function search(string $onglet, ?StatutApprobation $statut, ?string $terme, int $utilisateurId, bool $voitTout, int $offset, int $limit): Paginator;

    public function existePourStage(\App\Personnel\Domain\Entity\Stage $stage): bool;

    public function save(Attestation $entite): void;
}
