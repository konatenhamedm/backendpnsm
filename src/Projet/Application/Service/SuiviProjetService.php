<?php

namespace App\Projet\Application\Service;

use App\Parametrage\Application\Service\ParametreCle;
use App\Parametrage\Application\Service\ParametreService;
use App\Projet\Domain\Entity\Jalon;
use App\Projet\Domain\Entity\Projet;
use App\Projet\Domain\Enum\Meteo;
use App\Projet\Domain\Enum\StatutProjet;

/**
 * Avancement et météo d'un projet, calculés à partir de ses jalons (seuils paramétrables) :
 *  - avancement = poids des jalons terminés + moitié du poids des jalons en cours ;
 *  - rouge : trop de jalons en retard, un retard trop long ou un avancement trop en deçà du calendrier ;
 *  - orange : un jalon en retard, projet suspendu ou écart moyen ; vert sinon.
 */
class SuiviProjetService
{
    public function __construct(private readonly ParametreService $parametres)
    {
    }

    public function avancement(Projet $projet): float
    {
        $points = 0.0;
        foreach ($projet->getJalons() as $jalon) {
            $points += $jalon->getPoids() * $jalon->getStatut()->fraction();
        }

        return round(min(100.0, $points), 1);
    }

    /** Part du calendrier écoulée, en points d'avancement attendus. */
    public function avancementAttendu(Projet $projet, \DateTimeImmutable $maintenant): float
    {
        $debut = $projet->getDateDebut();
        $fin = $projet->getDateFin();
        $jour = $maintenant->setTime(0, 0);
        if ($jour < $debut) {
            return 0.0;
        }
        if ($jour >= $fin) {
            return 100.0;
        }

        return round(100 * ($jour->getTimestamp() - $debut->getTimestamp()) / ($fin->getTimestamp() - $debut->getTimestamp()), 1);
    }

    /**
     * @return array{avancement: float, avancementAttendu: float, ecart: float, jalonsEnRetard: int, retardMaxJours: int, meteo: Meteo, meteoLibelle: string, raisons: list<string>}
     */
    public function evaluer(Projet $projet, ?\DateTimeImmutable $maintenant = null): array
    {
        $maintenant ??= new \DateTimeImmutable();
        $avancement = $this->avancement($projet);
        $attendu = $this->avancementAttendu($projet, $maintenant);
        $ecart = round($attendu - $avancement, 1);
        $enRetard = array_filter($projet->getJalons()->toArray(), static fn (Jalon $j) => $j->estEnRetard($maintenant));
        $retardMax = $enRetard === [] ? 0 : max(array_map(static fn (Jalon $j) => (int) $j->getEcheance()->diff($maintenant->setTime(0, 0))->days, $enRetard));

        [$meteo, $raisons] = $projet->getStatut() === StatutProjet::TERMINE ? [Meteo::VERT, []] : $this->meteo(\count($enRetard), $retardMax, $ecart, $projet->getStatut());

        return [
            'avancement' => $avancement, 'avancementAttendu' => $attendu, 'ecart' => $ecart, 'jalonsEnRetard' => \count($enRetard),
            'retardMaxJours' => $retardMax, 'meteo' => $meteo, 'meteoLibelle' => $meteo->libelle(), 'raisons' => $raisons,
        ];
    }

    /**
     * @return array{0: Meteo, 1: list<string>}
     */
    private function meteo(int $enRetard, int $retardMax, float $ecart, StatutProjet $statut): array
    {
        $p = fn (ParametreCle $cle) => $this->parametres->getInt($cle);
        $rouge = [];
        $orange = [];

        $enRetard >= $p(ParametreCle::METEO_ROUGE_JALONS_RETARD) && $rouge[] = sprintf('%d jalons en retard', $enRetard);
        $retardMax > $p(ParametreCle::METEO_ROUGE_JOURS_RETARD) && $rouge[] = sprintf('Un jalon a %d jours de retard', $retardMax);
        $ecart > $p(ParametreCle::METEO_ROUGE_ECART_POINTS) && $rouge[] = sprintf('Avancement en retard de %s points sur le calendrier', $ecart);
        if ($rouge !== []) {
            return [Meteo::ROUGE, $rouge];
        }

        $enRetard >= $p(ParametreCle::METEO_ORANGE_JALONS_RETARD) && $orange[] = sprintf('%d jalon(s) en retard', $enRetard);
        $statut === StatutProjet::SUSPENDU && $orange[] = 'Projet suspendu';
        $ecart > $p(ParametreCle::METEO_ORANGE_ECART_POINTS) && $orange[] = sprintf('Avancement en retard de %s points sur le calendrier', $ecart);

        return $orange !== [] ? [Meteo::ORANGE, $orange] : [Meteo::VERT, []];
    }
}
