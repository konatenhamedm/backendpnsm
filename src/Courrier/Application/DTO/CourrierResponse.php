<?php

namespace App\Courrier\Application\DTO;

use App\Courrier\Domain\Entity\Courrier;
use App\Parametrage\Application\Service\EtatEcheance;

/**
 * Ligne de la liste des courriers.
 */
final readonly class CourrierResponse
{
    public function __construct(
        public int $id,
        public string $reference,
        public string $sens,
        public string $type,
        public string $objet,
        public string $correspondant,
        public ?string $source,
        public string $priorite,
        public bool $confidentiel,
        public string $statut,
        public ?string $pilote,
        public ?string $echeance,
        public EtatEcheance $etatEcheance,
        public string $creeLe,
        /** Photo du compte du pilote quand celui-ci est un agent. */
        public ?string $pilotePhoto = null,
        /** AGENT ou POLE : un avatar n'a de sens que pour une personne. */
        public ?string $piloteType = null,
    ) {
    }

    public static function from(Courrier $c, EtatEcheance $etat): self
    {
        return new self(
            (int) $c->getId(),
            $c->getReference(),
            $c->getSens()->value,
            $c->getType()->value,
            $c->getObjet(),
            $c->getCorrespondant(),
            $c->getSource()?->value,
            $c->getPriorite()->value,
            $c->isConfidentiel(),
            $c->getStatut()->value,
            $c->getPilote()?->libelleDestinataire(),
            $c->getEcheance()?->format('Y-m-d'),
            $etat,
            (string) $c->getCreatedAt()?->format(\DATE_ATOM),
            $c->getPilote()?->getAgent()?->getCompte()?->getPhoto()?->toRfc4122(),
            $c->getPilote() === null ? null : ($c->getPilote()->getAgent() ? 'AGENT' : 'POLE'),
        );
    }
}
