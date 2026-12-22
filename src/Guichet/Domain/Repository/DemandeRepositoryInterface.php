<?php

namespace App\Guichet\Domain\Repository;

use App\Guichet\Domain\Entity\Demande;
use Doctrine\ORM\Tools\Pagination\Paginator;

interface DemandeRepositoryInterface
{
    /**
     * @throws \App\Shared\Domain\Exception\NotFoundException
     */
    public function getById(int $id): Demande;

    public function findOneByReference(string $reference): ?Demande;

    /**
     * @param string|null $statut valeur de StatutDemande
     * @param bool $aQualifier seulement les demandes sans qualification
     * @param bool $messageNonLu seulement les demandes avec un message du demandeur non ouvert
     * @param \DateTimeImmutable|null $recuesAvant seulement les demandes encore « reçues » avant cette date
     *
     * @return Paginator<Demande>
     */
    public function search(?string $statut, ?string $type, ?string $qualification, bool $aQualifier, bool $messageNonLu, ?\DateTimeImmutable $recuesAvant, ?string $terme, int $offset, int $limit): Paginator;

    public function save(Demande $demande): void;
}
