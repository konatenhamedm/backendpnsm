<?php

namespace App\Reunion\Domain\Repository;

use App\Reunion\Domain\Entity\Decision;
use App\Reunion\Domain\Entity\Reunion;
use App\Reunion\Domain\Model\FiltreReunion;
use App\Reunion\Domain\Model\VisibiliteReunion;
use Doctrine\ORM\Tools\Pagination\Paginator;

interface ReunionRepositoryInterface
{
    /**
     * Une réunion hors de la visibilité du compte est traitée comme inexistante.
     *
     * @throws \App\Shared\Domain\Exception\NotFoundException
     */
    public function getVisible(int $id, VisibiliteReunion $visibilite): Reunion;

    /**
     * @throws \App\Shared\Domain\Exception\NotFoundException
     */
    public function getParCode(string $code): Reunion;

    public function search(FiltreReunion $filtre, VisibiliteReunion $visibilite, int $offset, int $limit): Paginator;

    /**
     * Décisions visibles ; onglets : toutes, en_retard, mes_decisions (dont je suis responsable).
     */
    public function searchDecisions(string $onglet, VisibiliteReunion $visibilite, \DateTimeImmutable $aujourdhui, int $offset, int $limit): Paginator;

    /**
     * @return list<Decision> décisions non réalisées dont l'échéance est dépassée et pas encore signalées
     */
    public function decisionsAsignaler(\DateTimeImmutable $aujourdhui): array;

    public function getDecision(int $reunionId, int $decisionId): Decision;

    /**
     * Réunions convoquées ou en cours sur une période (agenda).
     *
     * @return list<Reunion>
     */
    public function findConvoqueesEntre(\DateTimeImmutable $debut, \DateTimeImmutable $fin): array;

    /**
     * @return list<Reunion> occurrences d'une série, dans l'ordre
     */
    public function findBySerie(string $serie): array;

    public function save(Reunion $reunion): void;
}
