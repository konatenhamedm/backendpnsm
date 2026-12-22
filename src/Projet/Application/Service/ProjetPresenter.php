<?php

namespace App\Projet\Application\Service;

use App\Circuit\Domain\Repository\EtapeCircuitRepositoryInterface;
use App\Parametrage\Application\Service\ReferentielService;
use App\Parametrage\Domain\Enum\CodeReferentiel;
use App\Projet\Domain\Entity\Jalon;
use App\Projet\Domain\Entity\Projet;
use App\Projet\Domain\Enum\StatutJalon;
use App\Projet\Domain\Entity\ProjetMembre;
use App\Security\Domain\Entity\Utilisateur;

class ProjetPresenter
{
    public function __construct(
        private readonly SuiviProjetService $suivi,
        private readonly ProjetActionService $actions,
        private readonly LiensProjetService $liens,
        private readonly ReferentielService $referentiels,
        private readonly EtapeCircuitRepositoryInterface $historique,
    ) {
    }

    /**
     * Ligne du portefeuille.
     *
     * @return array<string, mixed>
     */
    public function ligne(Projet $p, ?array $evaluation = null): array
    {
        $e = $evaluation ?? $this->suivi->evaluer($p);

        return [
            'id' => $p->getId(), 'reference' => $p->getReference(), 'titre' => $p->getTitre(), 'statut' => $p->getStatut()->value,
            'pole' => $p->getUnite()->getNom(), 'poleId' => $p->getUnite()->getId(), 'responsable' => $p->getResponsable()->getPrenoms() . ' ' . $p->getResponsable()->getNom(),
            'financeur' => $p->getFinanceur(), 'budgetFcfa' => $p->getBudget(), 'dateDebut' => $p->getDateDebut()->format('Y-m-d'), 'dateFin' => $p->getDateFin()->format('Y-m-d'),
            'avancement' => $e['avancement'], 'meteo' => $e['meteo']->value, 'meteoLibelle' => $e['meteoLibelle'], 'jalonsEnRetard' => $e['jalonsEnRetard'],
            'jalonsTotal' => $p->getJalons()->count(),
            'jalonsTermines' => $p->getJalons()->filter(static fn (Jalon $j) => $j->getStatut() === StatutJalon::TERMINE)->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(Projet $p, Utilisateur $acteur): array
    {
        $e = $this->suivi->evaluer($p);
        $maintenant = new \DateTimeImmutable();

        return [
            'projet' => $this->ligne($p, $e),
            'description' => $p->getDescription(),
            'pilier' => $p->getPilier(), 'pilierLibelle' => $this->referentiels->libelle(CodeReferentiel::PILIER_STRATEGIQUE, $p->getPilier()),
            'motifFin' => $p->getMotifFin(),
            'suivi' => ['avancementAttendu' => $e['avancementAttendu'], 'ecart' => $e['ecart'], 'retardMaxJours' => $e['retardMaxJours'], 'raisons' => $e['raisons']],
            'membres' => array_values($p->getMembres()->map(static fn (ProjetMembre $m) => ['agentId' => $m->getAgent()->getId(), 'nom' => $m->getAgent()->getPrenoms() . ' ' . $m->getAgent()->getNom()])->toArray()),
            'poidsTotal' => $p->poidsTotal(),
            'jalons' => array_values($p->getJalons()->map(fn (Jalon $j) => [
                'id' => $j->getId(), 'libelle' => $j->getLibelle(), 'poids' => $j->getPoids(), 'echeance' => $j->getEcheance()->format('Y-m-d'), 'statut' => $j->getStatut()->value,
                'enRetard' => $j->estEnRetard($maintenant), 'responsableId' => $j->getResponsable()?->getId(),
                'responsable' => $j->getResponsable() ? $j->getResponsable()->getPrenoms() . ' ' . $j->getResponsable()->getNom() : null,
                'peutAvancer' => $this->actions->peutAvancerJalon($p, $j, $acteur),
            ])->toArray()),
            'liens' => $this->liens->visibles($p->getLiens(), $acteur),
            'historique' => array_map(static fn ($h) => [
                'de' => $h->getDe(), 'vers' => $h->getVers(), 'action' => $h->getAction(), 'acteur' => $h->getActeur()?->getNomComplet() ?? 'Système',
                'commentaire' => $h->getCommentaire(), 'le' => $h->getSurvenuAt()->format(\DATE_ATOM),
            ], $this->historique->findBySujet($p->codeCircuit(), (int) $p->getId())),
            'peutModifier' => $this->actions->peutModifierFiche($p, $acteur),
            'peutFixerPoids' => $this->actions->peutFixerPoids($p, $acteur),
            'actions' => $this->actions->disponibles($p, $acteur),
        ];
    }
}
