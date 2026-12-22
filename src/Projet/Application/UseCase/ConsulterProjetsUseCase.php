<?php

namespace App\Projet\Application\UseCase;

use App\Projet\Application\Service\ProjetPresenter;
use App\Projet\Application\Service\ProjetVisibiliteService;
use App\Projet\Application\Service\SuiviProjetService;
use App\Projet\Domain\Enum\Meteo;
use App\Projet\Domain\Enum\StatutProjet;
use App\Projet\Domain\Repository\ProjetRepositoryInterface;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Application\Service\Page;
use App\Shared\Application\Service\PageRequest;

/**
 * Lecture : portefeuille (filtres statut, météo, pôle), synthèse globale et par pôle, fiche.
 */
class ConsulterProjetsUseCase
{
    public function __construct(
        private readonly ProjetRepositoryInterface $projets,
        private readonly ProjetVisibiliteService $visibilite,
        private readonly SuiviProjetService $suivi,
        private readonly ProjetPresenter $presenter,
    ) {
    }

    public function lister(Utilisateur $acteur, PageRequest $pagination, ?StatutProjet $statut, ?Meteo $meteo, ?int $uniteId, ?string $terme): Page
    {
        $lignes = [];
        foreach ($this->projets->findVisibles($this->visibilite->pour($acteur), $statut, $uniteId, $terme) as $projet) {
            $evaluation = $this->suivi->evaluer($projet);
            if ($meteo === null || $evaluation['meteo'] === $meteo) {
                $lignes[] = $this->presenter->ligne($projet, $evaluation);
            }
        }

        return new Page(\array_slice($lignes, $pagination->offset(), $pagination->limit), $pagination->page, $pagination->limit, \count($lignes));
    }

    /**
     * Nombre de projets, budget cumulé, avancement moyen et météo : pour tout le portefeuille visible et pour chaque pôle.
     *
     * @return array{global: array<string, mixed>, poles: list<array<string, mixed>>}
     */
    public function synthese(Utilisateur $acteur): array
    {
        $groupes = ['' => []];
        foreach ($this->projets->findVisibles($this->visibilite->pour($acteur), null, null, null) as $projet) {
            $ligne = ['budget' => $projet->getBudget() ?? 0, 'avancement' => $this->suivi->avancement($projet), 'meteo' => $this->suivi->evaluer($projet)['meteo']->value, 'statut' => $projet->getStatut()->value];
            $groupes[''][] = $ligne;
            $groupes[$projet->getUnite()->getNom()][] = $ligne;
        }
        $global = $this->resumer($groupes['']);
        unset($groupes['']);
        ksort($groupes);

        return ['global' => $global, 'poles' => array_values(array_map(fn (string $pole, array $l) => ['pole' => $pole] + $this->resumer($l), array_keys($groupes), $groupes))];
    }

    /**
     * @return array<string, mixed>
     */
    public function voir(int $id, Utilisateur $acteur): array
    {
        return $this->presenter->detail($this->projets->getVisible($id, $this->visibilite->pour($acteur)), $acteur);
    }

    /**
     * @param list<array{budget: int, avancement: float, meteo: string, statut: string}> $lignes
     *
     * @return array<string, mixed>
     */
    private function resumer(array $lignes): array
    {
        $n = \count($lignes);

        return [
            'projets' => $n,
            'budgetFcfa' => array_sum(array_column($lignes, 'budget')),
            'avancementMoyen' => $n > 0 ? round(array_sum(array_column($lignes, 'avancement')) / $n, 1) : 0.0,
            'meteo' => array_merge(array_fill_keys(array_column(Meteo::cases(), 'value'), 0), array_count_values(array_column($lignes, 'meteo'))),
            'statuts' => array_merge(array_fill_keys(array_column(StatutProjet::cases(), 'value'), 0), array_count_values(array_column($lignes, 'statut'))),
        ];
    }
}
