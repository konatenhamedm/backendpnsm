<?php

namespace App\Planification\Domain\Model;

/**
 * Tâche exécutée seule à heure fixe (fuseau Africa/Abidjan). Chaque module déclare les siennes :
 * le planificateur les découvre automatiquement, les journalise et permet de les désactiver ou de les lancer à la main.
 */
interface TacheAutomatique
{
    public function code(): string;

    public function libelle(): string;

    /** Fréquence au format cron (minute heure jour mois jour-de-semaine). */
    public function frequence(): string;

    /**
     * @return int nombre d'éléments traités (dossiers relancés, comptes prévenus…)
     */
    public function executer(): int;
}
