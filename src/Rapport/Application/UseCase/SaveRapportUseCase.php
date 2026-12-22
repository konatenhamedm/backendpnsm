<?php

namespace App\Rapport\Application\UseCase;

use App\Organisation\Domain\Repository\AgentRepositoryInterface;
use App\Parametrage\Application\Service\ReferentielService;
use App\Parametrage\Domain\Enum\CodeReferentiel;
use App\Rapport\Application\DTO\SaveRapportRequest;
use App\Rapport\Application\Service\EcheanceRapportService;
use App\Rapport\Application\Service\RapportActionService;
use App\Rapport\Application\Service\RapportPresenter;
use App\Rapport\Application\Service\RapportVisibiliteService;
use App\Rapport\Domain\Entity\Rapport;
use App\Rapport\Domain\Repository\RapportRepositoryInterface;
use App\Security\Application\Service\AuditLogger;
use App\Security\Application\Service\DelegationService;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\RoleCode;
use App\Shared\Application\Service\NumerotationService;
use App\Shared\Domain\Enum\TypeReference;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\ForbiddenException;

/**
 * Crée un rapport (id null) ou le modifie tant qu'il est en brouillon. Le canevas et le circuit sont ceux du type au moment de la création.
 * Une synthèse de la Direction est rédigée par le suivi-évaluation ; un rapport de pôle, dans le pôle du rédacteur.
 */
class SaveRapportUseCase
{
    public function __construct(
        private readonly RapportRepositoryInterface $rapports,
        private readonly AgentRepositoryInterface $agents,
        private readonly ReferentielService $referentiels,
        private readonly EcheanceRapportService $echeances,
        private readonly NumerotationService $numerotation,
        private readonly RapportVisibiliteService $visibilite,
        private readonly RapportActionService $actions,
        private readonly DelegationService $delegations,
        private readonly RapportPresenter $presenter,
        private readonly AuditLogger $audit,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function execute(?int $id, SaveRapportRequest $d, Utilisateur $acteur): array
    {
        if ($id === null) {
            $type = $this->referentiels->exiger(CodeReferentiel::TYPE_RAPPORT, $d->type);
            // Tout est contrôlé avant de consommer un numéro de référence.
            $d->pilier === null || $this->referentiels->exiger(CodeReferentiel::PILIER_STRATEGIQUE, $d->pilier);
            $this->verifierRubriques($d, $type->getMeta()['rubriques'] ?? []);
            $rapport = $this->creer($d, $acteur);
        } else {
            $rapport = $this->rapports->getVisible($id, $this->visibilite->pour($acteur));
            $this->actions->peutModifier($rapport, $acteur) || throw new ForbiddenException('Seuls le rédacteur et son responsable de pôle modifient un rapport en brouillon.');
            $d->type === $rapport->getType() || throw new DomainException('Le type d\'un rapport ne change pas : créez un autre rapport.', 422);
            $type = $this->referentiels->valeur(CodeReferentiel::TYPE_RAPPORT, $rapport->getType());
        }

        if ($id !== null) {
            $d->pilier === null || $d->pilier === $rapport->getPilier() || $this->referentiels->exiger(CodeReferentiel::PILIER_STRATEGIQUE, $d->pilier);
            $this->verifierRubriques($d, $rapport->getRubriques());
        }

        $periodeFin = $d->periodeFin->setTime(0, 0);
        $rapport->rediger(
            $d->titre, $d->periodeDebut->setTime(0, 0), $periodeFin, $this->echeances->calculer($type?->getMeta()['echeance'] ?? null, $periodeFin),
            array_map(static fn ($t) => (string) $t, $d->contenu), $d->pilier, $d->financement,
        );
        $rapport->reprendre($this->sources($rapport, $d, $acteur));

        $this->rapports->save($rapport);
        $this->audit->log($id === null ? 'rapport.cree' : 'rapport.modifie', 'Rapport', $rapport->getId(), ['reference' => $rapport->getReference()]);

        return $this->presenter->detail($rapport, $acteur);
    }

    /**
     * @param list<array{code: string, libelle: string}> $rubriques
     */
    private function verifierRubriques(SaveRapportRequest $d, array $rubriques): void
    {
        $inconnues = array_diff(array_keys($d->contenu), array_column($rubriques, 'code'));
        $inconnues === [] || throw new DomainException('Rubrique inconnue pour ce type de rapport : ' . implode(', ', $inconnues) . '.', 422);
    }

    private function creer(SaveRapportRequest $d, Utilisateur $acteur): Rapport
    {
        $type = $this->referentiels->valeur(CodeReferentiel::TYPE_RAPPORT, $d->type);
        $circuit = $type->getMeta()['circuit'] ?? Rapport::CIRCUIT_POLE;
        if ($circuit === Rapport::CIRCUIT_DIRECTION && !$this->delegations->aUnDesRoles($acteur, [RoleCode::SUIVI_EVAL])) {
            throw new ForbiddenException('Les synthèses de la Direction sont rédigées par le suivi-évaluation.');
        }
        $unite = $this->agents->findOneByCompte($acteur)?->getUnite()
            ?? throw new DomainException('Votre compte n\'est rattaché à aucun dossier agent : impossible de rédiger un rapport.', 422);

        return new Rapport($this->numerotation->prochaine(TypeReference::RAPPORT), $d->type, $circuit, $type->getMeta()['rubriques'] ?? [], $unite, $acteur);
    }

    /**
     * @return list<Rapport>
     */
    private function sources(Rapport $rapport, SaveRapportRequest $d, Utilisateur $acteur): array
    {
        if ($d->sourceIds !== [] && !$rapport->estDeDirection()) {
            throw new DomainException('Seule une synthèse de la Direction reprend d\'autres rapports.', 422);
        }
        $sources = [];
        foreach (array_unique($d->sourceIds) as $sourceId) {
            $source = $this->rapports->getVisible((int) $sourceId, $this->visibilite->pour($acteur));
            if ($source->estDeDirection() || !$source->getStatut()->estValideParLePole()) {
                throw new DomainException(sprintf('Le rapport %s n\'est pas un rapport de pôle validé par son pôle.', $source->getReference()), 422);
            }
            $sources[] = $source;
        }

        return $sources;
    }
}
