<?php

namespace App\Assistance\Application\Service;

use App\Assistance\Application\Port\ModeleLangage;
use App\Fichier\Domain\Entity\Fichier;
use App\Fichier\Domain\Repository\FichierStorageInterface;
use App\Parametrage\Application\Service\ParametreCle;
use App\Parametrage\Application\Service\ParametreService;
use App\Shared\Domain\Exception\DomainException;

/**
 * Point d'entrée unique de l'assistance : elle propose, l'agent valide. Jamais sur un dossier confidentiel.
 */
class Assistant
{
    private const MIMES_LISIBLES = ['application/pdf', 'image/jpeg', 'image/png'];
    private const TAILLE_MAX_PIECE = 8 * 1024 * 1024;

    public function __construct(
        private readonly ModeleLangage $modele,
        private readonly ParametreService $parametres,
        private readonly FichierStorageInterface $stockage,
    ) {
    }

    /**
     * @return array{disponible: bool, raison: ?string}
     */
    public function etat(): array
    {
        return match (true) {
            !$this->parametres->getBool(ParametreCle::ASSISTANCE_IA) => ['disponible' => false, 'raison' => 'L\'assistance est désactivée par l\'administration.'],
            !$this->modele->configure() => ['disponible' => false, 'raison' => 'L\'assistance n\'est pas encore configurée sur le serveur.'],
            default => ['disponible' => true, 'raison' => null],
        };
    }

    public function interdireSiConfidentiel(bool $confidentiel): void
    {
        $confidentiel && throw new DomainException('L\'assistance n\'est jamais utilisée sur un dossier confidentiel.', 403);
    }

    /**
     * @param list<Fichier> $fichiers lus par le modèle s'ils sont de type PDF ou image et pas trop lourds
     */
    public function demander(string $systeme, string $demande, array $fichiers = [], int $maxJetons = 1500): string
    {
        $etat = $this->etat();
        $etat['disponible'] || throw new DomainException((string) $etat['raison'], 409);
        $pieces = [];
        foreach ($fichiers as $f) {
            if (\in_array($f->getMime(), self::MIMES_LISIBLES, true) && $f->getTaille() <= self::TAILLE_MAX_PIECE) {
                $pieces[] = ['mime' => $f->getMime(), 'contenu' => (string) file_get_contents($this->stockage->cheminLisible($f->getChemin()))];
            }
        }

        return $this->modele->repondre($systeme, $demande, $pieces, $maxJetons);
    }

    /**
     * Extrait l'objet JSON d'une réponse (le modèle l'entoure parfois de texte ou de balises de code).
     *
     * @return array<string, mixed>
     */
    public static function json(string $texte): array
    {
        $debut = strpos($texte, '{');
        $fin = strrpos($texte, '}');
        $donnees = $debut !== false && $fin !== false ? json_decode(substr($texte, $debut, $fin - $debut + 1), true) : null;

        return \is_array($donnees) ? $donnees : throw new DomainException('La proposition de l\'assistance est illisible : relancez la demande.', 502);
    }
}
