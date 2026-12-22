<?php

namespace App\Assistance\Application\Port;

/**
 * Modèle de langage interrogé par l'assistance. Une seule implémentation aujourd'hui (Google Gemini), remplaçable sans toucher aux cas d'usage.
 */
interface ModeleLangage
{
    public function configure(): bool;

    /**
     * @param list<array{mime: string, contenu: string}> $pieces documents ou images à lire (contenu brut, encodé ici)
     */
    public function repondre(string $systeme, string $demande, array $pieces = [], int $maxJetons = 1500): string;
}
