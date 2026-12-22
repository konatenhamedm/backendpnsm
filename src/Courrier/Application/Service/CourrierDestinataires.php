<?php

namespace App\Courrier\Application\Service;

use App\Courrier\Domain\Entity\Courrier;
use App\Security\Domain\Entity\Utilisateur;

/**
 * Les comptes concernés par un courrier : pilote, personnes imputées, rédacteur.
 */
class CourrierDestinataires
{
    /**
     * Comptes des imputés : l'agent, ou le responsable de l'unité imputée.
     *
     * @return list<Utilisateur>
     */
    public function imputes(Courrier $courrier, bool $piloteSeulement = false): array
    {
        $comptes = [];
        foreach ($courrier->getImputations() as $imputation) {
            if ($piloteSeulement && !$imputation->isPilote()) {
                continue;
            }
            $compte = $imputation->getAgent()?->getCompte() ?? $imputation->getUnite()?->getResponsable()?->getCompte();
            if ($compte !== null) {
                $comptes[] = $compte;
            }
        }

        return array_values(array_unique($comptes, SORT_REGULAR));
    }
}
