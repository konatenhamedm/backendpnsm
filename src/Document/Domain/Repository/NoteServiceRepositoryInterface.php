<?php

namespace App\Document\Domain\Repository;

use App\Document\Domain\Entity\NoteService;
use App\Document\Domain\Enum\StatutNote;
use Doctrine\ORM\Tools\Pagination\Paginator;

interface NoteServiceRepositoryInterface
{
    /**
     * @throws \App\Shared\Domain\Exception\NotFoundException
     */
    public function getById(int $id): NoteService;

    /**
     * @param string $onglet toutes | a_lire (publiées, pas encore lues par moi) | a_signer
     *
     * @return Paginator<NoteService>
     */
    public function search(string $onglet, ?StatutNote $statut, ?string $terme, int $utilisateurId, bool $voitTout, int $offset, int $limit): Paginator;

    public function save(NoteService $note): void;
}
