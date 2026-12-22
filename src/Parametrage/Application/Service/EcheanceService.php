<?php

namespace App\Parametrage\Application\Service;

/**
 * Applique la règle de couleur commune à tous les dossiers : vert, orange sous 25 % du délai restant,
 * rouge dès l'échéance dépassée (escalade au-delà de 48 h), gris si clôturé ou sans échéance.
 */
class EcheanceService
{
    public function __construct(
        private readonly CalendrierService $calendrier,
        private readonly ParametreService $parametres,
    ) {
    }

    public function evaluer(?\DateTimeImmutable $echeance, ?int $delaiJours, bool $clos, ?\DateTimeImmutable $maintenant = null): EtatEcheance
    {
        if ($clos) {
            return new EtatEcheance(EtatEcheance::GRIS, 'Clôturé');
        }
        if ($echeance === null) {
            return new EtatEcheance(EtatEcheance::GRIS, 'Sans échéance');
        }

        $maintenant ??= new \DateTimeImmutable();
        $aujourdhui = $maintenant->setTime(0, 0);
        $echeance = $echeance->setTime(0, 0);

        if ($aujourdhui > $echeance) {
            $retard = $this->calendrier->joursOuvresEntre($echeance, $aujourdhui);
            $heures = ($maintenant->getTimestamp() - $echeance->setTime(23, 59, 59)->getTimestamp()) / 3600;

            return new EtatEcheance(
                EtatEcheance::ROUGE,
                sprintf('En retard de %d j', max(1, $retard)),
                -$retard,
                $heures > $this->parametres->getInt(ParametreCle::SEUIL_ESCALADE_HEURES),
            );
        }

        $restants = $this->calendrier->joursOuvresEntre($aujourdhui, $echeance);
        $seuil = ($delaiJours ?? 0) * $this->parametres->getInt(ParametreCle::SEUIL_ORANGE_POURCENT) / 100;

        return new EtatEcheance(
            $delaiJours !== null && $restants < $seuil ? EtatEcheance::ORANGE : EtatEcheance::VERT,
            $restants === 0 ? 'Échéance aujourd\'hui' : sprintf('%d j restants', $restants),
            $restants,
        );
    }
}
