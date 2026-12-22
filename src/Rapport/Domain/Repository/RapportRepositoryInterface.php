<?php

namespace App\Rapport\Domain\Repository;

use App\Rapport\Domain\Entity\Rapport;
use App\Rapport\Domain\Model\FiltreRapport;
use App\Rapport\Domain\Model\VisibiliteRapport;
use Doctrine\ORM\Tools\Pagination\Paginator;

interface RapportRepositoryInterface
{
    /**
     * Un rapport hors de la visibilité du compte est traité comme inexistant.
     *
     * @throws \App\Shared\Domain\Exception\NotFoundException
     */
    public function getVisible(int $id, VisibiliteRapport $visibilite): Rapport;

    /**
     * @param list<string> $statutsActionnables étapes où le compte détient une action (onglet « à traiter »)
     */
    public function search(FiltreRapport $filtre, VisibiliteRapport $visibilite, array $statutsActionnables, int $offset, int $limit): Paginator;

    /**
     * Rapports de pôle validés par le pôle sur une période qui chevauche celle demandée : sources possibles d'une synthèse.
     *
     * @return list<Rapport>
     */
    public function findSourcesPossibles(\DateTimeImmutable $debut, \DateTimeImmutable $fin, VisibiliteRapport $visibilite): array;

    /**
     * Rapports en cours (non archivés) avec échéance, par échéance : échéancier par pôle.
     *
     * @return list<Rapport>
     */
    public function findPourEcheancier(VisibiliteRapport $visibilite): array;

    /**
     * @return list<Rapport> rapports encore en brouillon (non remis) ayant une échéance
     */
    public function findNonRendus(): array;

    /**
     * @return array<string, int> nombre de rapports par statut
     */
    public function compterParStatut(): array;

    /** Un rapport de ce type existe déjà pour ce pôle (ou pour la Direction) sur cette période. */
    public function existePourPeriode(string $type, \App\Organisation\Domain\Entity\Unite $unite, \DateTimeImmutable $periodeDebut): bool;

    public function save(Rapport $rapport): void;
}
