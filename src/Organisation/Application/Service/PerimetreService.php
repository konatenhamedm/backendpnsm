<?php

namespace App\Organisation\Application\Service;

use App\Organisation\Domain\Repository\AgentRepositoryInterface;
use App\Security\Application\Service\DelegationService;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\Perimetre;

/**
 * Calcule la portée d'un compte à partir de ses attributions de rôles : un rôle de pôle
 * couvre l'unité de l'attribution (ou celle du dossier agent), un rôle national tout le programme.
 * Une délégation étend la portée à celle du délégant.
 */
class PerimetreService
{
    /** @var array<int, Portee> */
    private array $cache = [];

    public function __construct(
        private readonly AgentRepositoryInterface $agents,
        private readonly DelegationService $delegations,
    ) {
    }

    public function portee(Utilisateur $utilisateur): Portee
    {
        return $this->cache[$utilisateur->getId()] ??= $this->calculer($utilisateur);
    }

    private function calculer(Utilisateur $utilisateur): Portee
    {
        $programme = false;
        $unites = [];

        foreach ([$utilisateur, ...$this->delegations->delegantsActifs($utilisateur)] as $source) {
            $uniteDuDossier = $this->agents->findOneByCompte($source)?->getUnite()->getId();
            foreach ($source->getAttributions() as $attribution) {
                if (!$attribution->estEffectifLe(new \DateTimeImmutable())) {
                    continue;
                }
                match ($attribution->getRole()->getPerimetre()) {
                    Perimetre::PROGRAMME => $programme = true,
                    Perimetre::POLE => $unites[] = $attribution->getUnite()?->getId() ?? $uniteDuDossier,
                    Perimetre::DOSSIERS_PROPRES => null,
                };
            }
        }

        return new Portee($programme, array_values(array_unique(array_filter($unites))), $this->agents->findOneByCompte($utilisateur)?->getId());
    }
}
