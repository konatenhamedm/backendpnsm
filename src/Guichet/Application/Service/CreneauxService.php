<?php

namespace App\Guichet\Application\Service;

use App\Accueil\Domain\Repository\RendezVousRepositoryInterface;
use App\Organisation\Domain\Entity\Agent;
use App\Parametrage\Application\Service\CalendrierService;
use App\Parametrage\Application\Service\ParametreCle;
use App\Parametrage\Application\Service\ParametreService;

/**
 * Créneaux de rendez-vous offerts au public : jours ouvrés, plage et durée fixées dans les paramètres,
 * créneaux déjà pris (ou demandés) exclus.
 */
class CreneauxService
{
    public function __construct(
        private readonly ParametreService $parametres,
        private readonly CalendrierService $calendrier,
        private readonly RendezVousRepositoryInterface $rendezVous,
    ) {
    }

    /**
     * @return list<array{debut: string, fin: string}>
     */
    public function libres(\DateTimeImmutable $jour, ?Agent $agent): array
    {
        $jour = $jour->setTime(0, 0);
        if (!$this->calendrier->estJourOuvre($jour)) {
            return [];
        }
        [$h1, $m1] = array_map('intval', explode(':', $this->parametres->get(ParametreCle::CRENEAU_DEBUT)));
        [$h2, $m2] = array_map('intval', explode(':', $this->parametres->get(ParametreCle::CRENEAU_FIN)));
        $duree = max(5, $this->parametres->getInt(ParametreCle::CRENEAU_DUREE));
        $fermeture = $jour->setTime($h2, $m2);
        $pris = $this->rendezVous->entre($jour, $jour->modify('+1 day'), $agent === null ? null : [$agent->getId()]);
        $maintenant = new \DateTimeImmutable();

        $creneaux = [];
        for ($debut = $jour->setTime($h1, $m1); ($fin = $debut->modify("+{$duree} minutes")) <= $fermeture; $debut = $fin) {
            $occupe = array_filter($pris, static fn ($r) => $r->getDebutAt() < $fin && $r->getFinAt() > $debut);
            if ($occupe === [] && $debut > $maintenant) {
                $creneaux[] = ['debut' => $debut->format(\DATE_ATOM), 'fin' => $fin->format(\DATE_ATOM)];
            }
        }

        return $creneaux;
    }
}
