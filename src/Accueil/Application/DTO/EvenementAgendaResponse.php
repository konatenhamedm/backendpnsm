<?php

namespace App\Accueil\Application\DTO;

use App\Accueil\Domain\Entity\RendezVous;
use App\Reunion\Domain\Entity\Reunion;

/**
 * Une ligne de l'agenda : rendez-vous ou réunion convoquée.
 */
final readonly class EvenementAgendaResponse
{
    /**
     * @param array{nom: string, organisation: ?string, email: ?string, telephone: ?string}|null $demandeur
     */
    public function __construct(
        public string $type,
        public int $id,
        public string $titre,
        public string $debut,
        public string $fin,
        public ?string $lieu,
        public string $statut,
        public ?string $motif,
        public string $origine,
        public ?int $agentId,
        public ?string $agent,
        public ?array $demandeur,
        public array $actions,
    ) {
    }

    /**
     * @param list<string> $actions
     */
    public static function rendezVous(RendezVous $r, array $actions): self
    {
        $a = $r->getAgent();

        return new self(
            'RENDEZ_VOUS', $r->getId(), $r->getTitre(), $r->getDebutAt()->format(\DATE_ATOM), $r->getFinAt()->format(\DATE_ATOM), $r->getLieu(), $r->getStatut()->value, $r->getMotif(),
            $r->getDemandeur() === null ? 'INTERNE' : 'GUICHET', $a?->getId(), $a === null ? $r->getUnite()?->getNom() : $a->getPrenoms() . ' ' . $a->getNom(), $r->getDemandeur(), $actions,
        );
    }

    public static function reunion(Reunion $r): self
    {
        return new self('REUNION', $r->getId(), $r->getTitre(), $r->getDebutAt()->format(\DATE_ATOM), $r->getFinAt()->format(\DATE_ATOM), $r->getLieu(), $r->getStatut()->value, $r->getOrdreDuJour(), 'INTERNE', null, null, null, []);
    }
}
