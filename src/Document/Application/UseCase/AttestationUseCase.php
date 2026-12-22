<?php

namespace App\Document\Application\UseCase;

use App\Circuit\Domain\Repository\EtapeCircuitRepositoryInterface;
use App\Document\Application\DTO\SaveAttestationRequest;
use App\Document\Application\Service\ApprobationActions;
use App\Document\Domain\Entity\Attestation;
use App\Document\Domain\Enum\StatutApprobation;
use App\Document\Domain\Repository\AttestationRepositoryInterface;
use App\Organisation\Domain\Repository\AgentRepositoryInterface;
use App\Personnel\Domain\Repository\StageRepositoryInterface;
use App\Security\Application\Service\AuditLogger;
use App\Security\Application\Service\DelegationService;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\RoleCode;
use App\Shared\Application\Service\NumerotationService;
use App\Shared\Application\Service\Page;
use App\Shared\Application\Service\PageRequest;
use App\Shared\Domain\Enum\TypeReference;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\ForbiddenException;

/**
 * Attestations de stage et de travail : préparation, circuit (signature du Directeur) et édition.
 */
class AttestationUseCase
{
    private const ROLES_SUIVI = [RoleCode::DIRECTEUR, RoleCode::ADJOINT, RoleCode::SECR_CENTRAL, RoleCode::RH, RoleCode::ADMIN];

    public function __construct(
        private readonly AttestationRepositoryInterface $attestations,
        private readonly StageRepositoryInterface $stages,
        private readonly AgentRepositoryInterface $agents,
        private readonly ApprobationActions $actions,
        private readonly NumerotationService $numerotation,
        private readonly EtapeCircuitRepositoryInterface $historique,
        private readonly DelegationService $delegations,
        private readonly AuditLogger $audit,
    ) {
    }

    public function lister(Utilisateur $acteur, PageRequest $page, string $onglet, ?StatutApprobation $statut, ?string $terme): Page
    {
        return Page::fromPaginator($this->attestations->search($onglet, $statut, $terme, (int) $acteur->getId(), $this->voitTout($acteur), $page->offset(), $page->limit),
            $page->page, $page->limit, $this->ligne(...));
    }

    /**
     * @return array<string, mixed>
     */
    public function voir(int $id, Utilisateur $acteur): array
    {
        return $this->detail($this->visible($id, $acteur), $acteur);
    }

    /**
     * @return array<string, mixed>
     */
    public function creer(SaveAttestationRequest $d, Utilisateur $acteur): array
    {
        $stage = $agent = null;
        if ($d->type === Attestation::STAGE) {
            $stage = $this->stages->getById($d->stageId ?? throw new DomainException('Choisissez le stage.', 422));
            $stage->getRapport() !== null || !$stage->estEnCours() || throw new DomainException('L\'attestation est délivrée quand le stage est terminé ou le rapport de stage déposé.', 409);
            $this->attestations->existePourStage($stage) && throw new DomainException('Une attestation existe déjà pour ce stage.', 409);
        } else {
            $agent = $this->agents->getById($d->agentId ?? throw new DomainException('Choisissez l\'agent.', 422));
        }
        $attestation = new Attestation($this->numerotation->prochaine(TypeReference::ATTESTATION), $d->type, $stage, $agent, $acteur);
        $this->attestations->save($attestation);
        $this->audit->log('attestation.creee', 'Attestation', $attestation->getId(), ['reference' => $attestation->getReference()]);

        return $this->detail($attestation, $acteur);
    }

    /**
     * @return array<string, mixed>
     */
    public function action(int $id, string $action, Utilisateur $acteur, ?string $motif): array
    {
        $attestation = $this->visible($id, $acteur);
        $this->actions->executer($attestation, $action, $acteur, $motif);
        $this->attestations->save($attestation);
        $this->audit->log('attestation.' . $action, 'Attestation', $attestation->getId(), ['reference' => $attestation->getReference()]);

        return $this->detail($attestation, $acteur);
    }

    public function visible(int $id, Utilisateur $acteur): Attestation
    {
        $attestation = $this->attestations->getById($id);
        $this->voitTout($acteur) || $attestation->getCreateur() === $acteur || throw new ForbiddenException('Cette attestation ne vous concerne pas.');

        return $attestation;
    }

    private function voitTout(Utilisateur $acteur): bool
    {
        return $this->delegations->aUnDesRoles($acteur, self::ROLES_SUIVI);
    }

    /**
     * @return array<string, mixed>
     */
    public function ligne(Attestation $p): array
    {
        return [
            'id' => $p->getId(), 'reference' => $p->getReference(), 'type' => $p->getType(), 'intitule' => $p->getIntitule(), 'statut' => $p->getStatut()->value,
            'redacteur' => $p->getCreateur()->getNomComplet(), 'creeLe' => $p->getCreatedAt()?->format(\DATE_ATOM), 'signeLe' => $p->getSigneAt()?->format(\DATE_ATOM),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detail(Attestation $p, Utilisateur $acteur): array
    {
        $s = $p->getStage();

        return [
            'attestation' => $this->ligne($p), 'motifRejet' => $p->getMotifRejet(),
            'stage' => $s ? ['ecole' => $s->getEcole(), 'theme' => $s->getTheme(), 'debut' => $s->getDebut()->format('Y-m-d'), 'fin' => $s->getFin()->format('Y-m-d'), 'unite' => $s->getUnite()->getNom()] : null,
            'agent' => $p->getAgent() ? ['fonction' => $p->getAgent()->getFonction(), 'unite' => $p->getAgent()->getUnite()->getNom()] : null,
            'signature' => $p->getSignePar() ? ['par' => $p->getSignePar()->getNomComplet(), 'le' => $p->getSigneAt()?->format(\DATE_ATOM), 'code' => $p->getCodeVerification()] : null,
            'historique' => array_map(static fn ($e) => [
                'de' => $e->getDe(), 'vers' => $e->getVers(), 'action' => $e->getAction(), 'acteur' => $e->getActeur()?->getNomComplet() ?? 'Système',
                'parDelegationDe' => $e->getParDelegationDe()?->getNomComplet(), 'commentaire' => $e->getCommentaire(), 'le' => $e->getSurvenuAt()->format(\DATE_ATOM),
            ], $this->historique->findBySujet($p->codeCircuit(), (int) $p->getId())),
            'actions' => $this->actions->disponibles($p, $acteur),
        ];
    }
}
