<?php

namespace App\Parametrage\Application\Service;

use App\Parametrage\Domain\Repository\JourFerieRepositoryInterface;

/**
 * Calcul en jours ouvrés : du lundi au vendredi, hors jours fériés.
 */
class CalendrierService
{
    /** Jours fériés fixes (mois-jour) : 1er janv., 1er mai, 7 août, 15 août, 1er nov., 15 nov., 25 déc. */
    private const FERIES_FIXES = ['01-01', '05-01', '08-07', '08-15', '11-01', '11-15', '12-25'];

    public function __construct(private readonly JourFerieRepositoryInterface $jours)
    {
    }

    public function estJourOuvre(\DateTimeImmutable $date): bool
    {
        return (int) $date->format('N') < 6
            && !\in_array($date->format('m-d'), self::FERIES_FIXES, true)
            && !$this->jours->existsOn($date);
    }

    /**
     * Ajoute $nombre jours ouvrés à une date (le jour de départ n'est pas compté).
     */
    public function ajouterJoursOuvres(\DateTimeImmutable $depuis, int $nombre): \DateTimeImmutable
    {
        $date = $depuis;
        while ($nombre > 0) {
            $date = $date->modify('+1 day');
            if ($this->estJourOuvre($date)) {
                --$nombre;
            }
        }

        return $date;
    }

    /**
     * Nombre de jours ouvrés entre deux dates (début exclu, fin incluse). Négatif si fin < début.
     */
    public function joursOuvresEntre(\DateTimeImmutable $debut, \DateTimeImmutable $fin): int
    {
        if ($fin < $debut) {
            return -$this->joursOuvresEntre($fin, $debut);
        }

        $compte = 0;
        for ($date = $debut->modify('+1 day'); $date <= $fin; $date = $date->modify('+1 day')) {
            $compte += (int) $this->estJourOuvre($date);
        }

        return $compte;
    }
}
