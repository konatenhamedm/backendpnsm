<?php

namespace App\Projet\Application\Service;

use App\Mission\Application\Service\MissionVisibiliteService;
use App\Mission\Domain\Repository\MissionRepositoryInterface;
use App\Projet\Domain\Entity\ProjetLien;
use App\Projet\Domain\Enum\TypeLien;
use App\Rapport\Application\Service\RapportVisibiliteService;
use App\Rapport\Domain\Repository\RapportRepositoryInterface;
use App\Reunion\Application\Service\ReunionVisibiliteService;
use App\Reunion\Domain\Repository\ReunionRepositoryInterface;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Exception\NotFoundException;

/**
 * Retrouve, pour un lien de projet, l'objet des autres modules que le compte a le droit de voir.
 */
class LiensProjetService
{
    public function __construct(
        private readonly MissionRepositoryInterface $missions,
        private readonly MissionVisibiliteService $missionsVisibles,
        private readonly ReunionRepositoryInterface $reunions,
        private readonly ReunionVisibiliteService $reunionsVisibles,
        private readonly RapportRepositoryInterface $rapports,
        private readonly RapportVisibiliteService $rapportsVisibles,
    ) {
    }

    /**
     * @return array{type: string, id: int, reference: string, titre: string, statut: string, lien: string}
     *
     * @throws NotFoundException si l'objet n'existe pas ou n'est pas visible du compte
     */
    public function resoudre(TypeLien $type, int $objetId, Utilisateur $acteur): array
    {
        [$reference, $titre, $statut, $chemin] = match ($type) {
            TypeLien::MISSION => (function () use ($objetId, $acteur) {
                $m = $this->missions->getVisible($objetId, $this->missionsVisibles->pour($acteur));

                return [$m->getReference(), $m->getObjet(), $m->getStatut()->value, '/missions/'];
            })(),
            TypeLien::REUNION => (function () use ($objetId, $acteur) {
                $r = $this->reunions->getVisible($objetId, $this->reunionsVisibles->pour($acteur));

                return [$r->getReference(), $r->getTitre(), $r->getStatut()->value, '/reunions/'];
            })(),
            TypeLien::RAPPORT => (function () use ($objetId, $acteur) {
                $r = $this->rapports->getVisible($objetId, $this->rapportsVisibles->pour($acteur));

                return [$r->getReference(), $r->getTitre(), $r->getStatut()->value, '/rapports/'];
            })(),
        };

        return ['type' => $type->value, 'id' => $objetId, 'reference' => $reference, 'titre' => $titre, 'statut' => $statut, 'lien' => $chemin . $objetId];
    }

    /**
     * Liens visibles du compte ; ceux qu'il ne peut pas ouvrir sont omis.
     *
     * @param iterable<ProjetLien> $liens
     *
     * @return list<array<string, mixed>>
     */
    public function visibles(iterable $liens, Utilisateur $acteur): array
    {
        $vus = [];
        foreach ($liens as $lien) {
            try {
                $vus[] = ['id' => $lien->getId()] + $this->resoudre($lien->getType(), $lien->getObjetId(), $acteur);
            } catch (NotFoundException) {
            }
        }

        return $vus;
    }
}
