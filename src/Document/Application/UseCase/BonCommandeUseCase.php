<?php

namespace App\Document\Application\UseCase;

use App\Circuit\Domain\Repository\EtapeCircuitRepositoryInterface;
use App\Document\Application\DTO\LigneBonCommandeRequest;
use App\Document\Application\DTO\SaveBonCommandeRequest;
use App\Document\Application\Service\ApprobationActions;
use App\Document\Domain\Entity\BonCommande;
use App\Document\Domain\Enum\StatutApprobation;
use App\Document\Domain\Repository\BonCommandeRepositoryInterface;
use App\Organisation\Domain\Repository\AgentRepositoryInterface;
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
 * Bons de commande : rédaction, visa de la DAF, signature du Directeur.
 */
class BonCommandeUseCase
{
    private const ROLES_SUIVI = [RoleCode::DIRECTEUR, RoleCode::ADJOINT, RoleCode::SECR_CENTRAL, RoleCode::DAF, RoleCode::CONTROLEUR, RoleCode::ADMIN];

    public function __construct(
        private readonly BonCommandeRepositoryInterface $bons,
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
        return Page::fromPaginator($this->bons->search($onglet, $statut, $terme, (int) $acteur->getId(), $this->voitTout($acteur), $page->offset(), $page->limit),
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
    public function enregistrer(?int $id, SaveBonCommandeRequest $d, Utilisateur $acteur): array
    {
        if ($id === null) {
            $unite = $this->agents->findOneByCompte($acteur)?->getUnite()
                ?? throw new DomainException('Votre compte n\'est rattaché à aucun dossier agent : impossible de rédiger un bon de commande.', 422);
            $bon = new BonCommande($this->numerotation->prochaine(TypeReference::BON_COMMANDE), $unite, $acteur);
        } else {
            $bon = $this->bons->getById($id);
            $bon->getCreateur() === $acteur || throw new ForbiddenException('Seul le rédacteur modifie son brouillon.');
        }
        $bon->rediger($d->fournisseur, $d->objet, array_map(static fn (LigneBonCommandeRequest $l) => ['designation' => $l->designation, 'quantite' => $l->quantite, 'prixUnitaire' => $l->prixUnitaire], $d->lignes), $d->imputation ?: null, $d->livraisonAt?->setTime(0, 0));
        $this->bons->save($bon);
        $this->audit->log($id === null ? 'bon_commande.cree' : 'bon_commande.modifie', 'BonCommande', $bon->getId(), ['reference' => $bon->getReference(), 'montant' => $bon->getMontant()]);

        return $this->detail($bon, $acteur);
    }

    /**
     * @return array<string, mixed>
     */
    public function action(int $id, string $action, Utilisateur $acteur, ?string $motif): array
    {
        $bon = $this->visible($id, $acteur);
        $this->actions->executer($bon, $action, $acteur, $motif);
        $this->bons->save($bon);
        $this->audit->log('bon_commande.' . $action, 'BonCommande', $bon->getId(), ['reference' => $bon->getReference()]);

        return $this->detail($bon, $acteur);
    }

    public function visible(int $id, Utilisateur $acteur): BonCommande
    {
        $bon = $this->bons->getById($id);
        $this->voitTout($acteur) || $bon->getCreateur() === $acteur || throw new ForbiddenException('Ce bon de commande ne vous concerne pas.');

        return $bon;
    }

    private function voitTout(Utilisateur $acteur): bool
    {
        return $this->delegations->aUnDesRoles($acteur, self::ROLES_SUIVI);
    }

    /**
     * @return array<string, mixed>
     */
    public function ligne(BonCommande $p): array
    {
        return [
            'id' => $p->getId(), 'reference' => $p->getReference(), 'fournisseur' => $p->getFournisseur(), 'objet' => $p->getObjet(), 'montantFcfa' => $p->getMontant(),
            'statut' => $p->getStatut()->value, 'pole' => $p->getUnite()->getNom(), 'redacteur' => $p->getCreateur()->getNomComplet(),
            'creeLe' => $p->getCreatedAt()?->format(\DATE_ATOM), 'signeLe' => $p->getSigneAt()?->format(\DATE_ATOM),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detail(BonCommande $p, Utilisateur $acteur): array
    {
        return [
            'bon' => $this->ligne($p), 'lignes' => $p->getLignes(), 'imputation' => $p->getImputation(), 'livraisonAt' => $p->getLivraisonAt()?->format('Y-m-d'), 'motifRejet' => $p->getMotifRejet(),
            'signature' => $p->getSignePar() ? ['par' => $p->getSignePar()->getNomComplet(), 'le' => $p->getSigneAt()?->format(\DATE_ATOM), 'code' => $p->getCodeVerification()] : null,
            'historique' => array_map(static fn ($e) => [
                'de' => $e->getDe(), 'vers' => $e->getVers(), 'action' => $e->getAction(), 'acteur' => $e->getActeur()?->getNomComplet() ?? 'Système',
                'parDelegationDe' => $e->getParDelegationDe()?->getNomComplet(), 'commentaire' => $e->getCommentaire(), 'le' => $e->getSurvenuAt()->format(\DATE_ATOM),
            ], $this->historique->findBySujet($p->codeCircuit(), (int) $p->getId())),
            'actions' => $this->actions->disponibles($p, $acteur),
        ];
    }
}
