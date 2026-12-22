<?php

namespace App\Rapport\Application\Service;

use App\Parametrage\Application\Service\CalendrierService;
use App\Parametrage\Application\Service\ParametreCle;
use App\Parametrage\Application\Service\ParametreService;

/**
 * Échéance de dépôt d'un rapport, d'après la règle portée par son type et la fin de sa période :
 *  - MENSUEL : le jour du paramètre « échéance du rapport mensuel » du mois suivant, plus `decalageJours` ;
 *  - JOUR_MOIS_SUIVANT : `jour` du mois suivant ;
 *  - JOUR_ANNEE_SUIVANTE : `jour`/`mois` de l'année suivante ;
 *  - JOURS_OUVRES : `jours` jours ouvrés après la fin de période.
 */
class EcheanceRapportService
{
    public function __construct(private readonly CalendrierService $calendrier, private readonly ParametreService $parametres)
    {
    }

    /**
     * @param array<string, mixed>|null $regle
     */
    public function calculer(?array $regle, \DateTimeImmutable $periodeFin): ?\DateTimeImmutable
    {
        if ($regle === null) {
            return null;
        }
        $moisSuivant = $periodeFin->modify('first day of next month')->setTime(0, 0);

        return match ($regle['mode'] ?? null) {
            'MENSUEL' => $this->jourDuMois($moisSuivant, $this->parametres->getInt(ParametreCle::ECHEANCE_RAPPORT_MENSUEL))->modify(sprintf('+%d days', (int) ($regle['decalageJours'] ?? 0))),
            'JOUR_MOIS_SUIVANT' => $this->jourDuMois($moisSuivant, (int) $regle['jour']),
            'JOUR_ANNEE_SUIVANTE' => $this->jourDuMois($periodeFin->setDate((int) $periodeFin->format('Y') + 1, (int) $regle['mois'], 1)->setTime(0, 0), (int) $regle['jour']),
            'JOURS_OUVRES' => $this->calendrier->ajouterJoursOuvres($periodeFin->setTime(0, 0), (int) $regle['jours']),
            default => null,
        };
    }

    /** Jour demandé du mois, ramené au dernier jour si le mois est plus court. */
    private function jourDuMois(\DateTimeImmutable $moisDebut, int $jour): \DateTimeImmutable
    {
        return $moisDebut->setDate((int) $moisDebut->format('Y'), (int) $moisDebut->format('n'), min($jour, (int) $moisDebut->format('t')));
    }
}
