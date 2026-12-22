<?php

namespace App\Rapport\Application\UseCase;

use App\Circuit\Application\Service\CircuitEngine;
use App\Rapport\Application\Service\RapportPresenter;
use App\Rapport\Application\Service\RapportVisibiliteService;
use App\Rapport\Domain\Entity\Rapport;
use App\Rapport\Domain\Entity\RapportVersion;
use App\Rapport\Domain\Model\FiltreRapport;
use App\Rapport\Domain\Repository\RapportRepositoryInterface;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Application\Service\Page;
use App\Shared\Application\Service\PageRequest;
use App\Shared\Domain\Exception\NotFoundException;

/**
 * Lecture : liste, fiche, versions et différences, échéancier par pôle, rapports de pôle à reprendre dans une synthèse.
 */
class ConsulterRapportsUseCase
{
    public function __construct(
        private readonly RapportRepositoryInterface $rapports,
        private readonly RapportVisibiliteService $visibilite,
        private readonly RapportPresenter $presenter,
        private readonly CircuitEngine $engine,
    ) {
    }

    public function lister(Utilisateur $acteur, PageRequest $pagination, FiltreRapport $filtre): Page
    {
        $actionnables = array_values(array_unique([...$this->engine->etapesActionnables('rapport_pole', $acteur), ...$this->engine->etapesActionnables('rapport_direction', $acteur)]));

        return Page::fromPaginator(
            $this->rapports->search($filtre, $this->visibilite->pour($acteur), $actionnables, $pagination->offset(), $pagination->limit),
            $pagination->page, $pagination->limit, $this->presenter->ligne(...),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function voir(int $id, Utilisateur $acteur): array
    {
        return $this->presenter->detail($this->charger($id, $acteur), $acteur);
    }

    /**
     * Différences rubrique par rubrique entre deux versions (par défaut, la précédente).
     *
     * @return array<string, mixed>
     */
    public function differences(int $id, int $numero, ?int $avec, Utilisateur $acteur): array
    {
        $rapport = $this->charger($id, $acteur);
        $apres = $this->version($rapport, $numero);
        $avant = $this->version($rapport, $avec ?? $numero - 1, false);

        $rubriques = [];
        foreach ($rapport->getRubriques() as $rubrique) {
            $ancien = $avant?->getContenu()[$rubrique['code']] ?? '';
            $nouveau = $apres->getContenu()[$rubrique['code']] ?? '';
            $rubriques[] = $rubrique + [
                'changement' => $ancien === $nouveau ? 'identique' : ($ancien === '' ? 'ajoute' : 'modifie'), 'avant' => $ancien, 'apres' => $nouveau,
            ];
        }

        return ['de' => $avant?->getNumero(), 'vers' => $apres->getNumero(), 'rubriques' => $rubriques];
    }

    /**
     * Échéancier : les rapports attendus de chaque pôle, par échéance, avec leur couleur.
     *
     * @return list<array{pole: string, rapports: list<\App\Rapport\Application\DTO\RapportResponse>}>
     */
    public function echeancier(Utilisateur $acteur): array
    {
        $poles = [];
        foreach ($this->rapports->findPourEcheancier($this->visibilite->pour($acteur)) as $rapport) {
            $poles[$rapport->getUnite()->getNom()][] = $this->presenter->ligne($rapport);
        }
        ksort($poles);

        return array_map(static fn (string $pole, array $rapports) => ['pole' => $pole, 'rapports' => $rapports], array_keys($poles), $poles);
    }

    /**
     * @return list<\App\Rapport\Application\DTO\RapportResponse>
     */
    public function sourcesPossibles(int $id, Utilisateur $acteur): array
    {
        $rapport = $this->charger($id, $acteur);

        return array_map($this->presenter->ligne(...), $this->rapports->findSourcesPossibles($rapport->getPeriodeDebut(), $rapport->getPeriodeFin(), $this->visibilite->pour($acteur)));
    }

    private function charger(int $id, Utilisateur $acteur): Rapport
    {
        return $this->rapports->getVisible($id, $this->visibilite->pour($acteur));
    }

    private function version(Rapport $rapport, int $numero, bool $obligatoire = true): ?RapportVersion
    {
        foreach ($rapport->getVersions() as $version) {
            if ($version->getNumero() === $numero) {
                return $version;
            }
        }

        return $obligatoire ? throw new NotFoundException('Version de rapport', $numero) : null;
    }
}
