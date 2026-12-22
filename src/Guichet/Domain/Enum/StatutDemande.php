<?php

namespace App\Guichet\Domain\Enum;

/**
 * Les cinq étapes montrées au public ; les libellés internes restent plus fins côté agent.
 */
enum StatutDemande: string
{
    case RECUE = 'RECUE';
    case EN_COURS = 'EN_COURS';
    case RDV_PROPOSE = 'RDV_PROPOSE';
    case REPONDUE = 'REPONDUE';
    case CLOTUREE = 'CLOTUREE';

    public function libellePublic(): string
    {
        return match ($this) {
            self::RECUE => 'Demande reçue',
            self::EN_COURS => 'En cours de traitement',
            self::RDV_PROPOSE => 'Rendez-vous proposé',
            self::REPONDUE => 'Réponse apportée',
            self::CLOTUREE => 'Demande clôturée',
        };
    }

    public function estClose(): bool
    {
        return $this === self::CLOTUREE;
    }
}
