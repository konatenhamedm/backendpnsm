<?php

namespace App\Archive\Application\UseCase;

use App\Archive\Application\DTO\ClasserRequest;
use App\Archive\Application\DTO\LotRequest;
use App\Archive\Application\Service\ArchivePresenter;
use App\Archive\Domain\Entity\Archive;
use App\Archive\Domain\Enum\AccesArchive;
use App\Archive\Domain\Enum\StatutArchive;
use App\Archive\Domain\Enum\TypeDossier;
use App\Archive\Domain\Repository\ArchiveRepositoryInterface;
use App\Circuit\Application\Service\CircuitEngine;
use App\Circuit\Domain\Repository\EtapeCircuitRepositoryInterface;
use App\Fichier\Domain\Repository\FichierRepositoryInterface;
use App\Security\Application\Service\AuditLogger;
use App\Security\Application\Service\DelegationService;
use App\Security\Application\Service\PermissionChecker;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction;
use App\Security\Domain\Enum\RoleCode;
use App\Shared\Application\Service\NumerotationService;
use App\Shared\Application\Service\Page;
use App\Shared\Application\Service\PageRequest;
use App\Shared\Domain\Enum\TypeReference;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\ForbiddenException;

/**
 * Archives : recherche, classement par l'archiviste, décision à l'échéance (conserver ou détruire) et numérisation de lots papier.
 */
class ArchiveUseCase
{
    public function __construct(
        private readonly ArchiveRepositoryInterface $archives,
        private readonly FichierRepositoryInterface $fichiers,
        private readonly CircuitEngine $engine,
        private readonly EtapeCircuitRepositoryInterface $historique,
        private readonly NumerotationService $numerotation,
        private readonly PermissionChecker $permissions,
        private readonly DelegationService $delegations,
        private readonly ArchivePresenter $presenter,
        private readonly AuditLogger $audit,
    ) {
    }

    /** Onglets : toutes, a_classer. L'accès restreint se lit dans la fiche, avec autorisation. */
    public function lister(PageRequest $page, string $onglet, ?string $terme, ?StatutArchive $statut, ?TypeDossier $type, ?AccesArchive $acces, ?int $rubriqueId): Page
    {
        $statut = $onglet === 'a_classer' ? StatutArchive::A_CLASSER : $statut;

        return Page::fromPaginator($this->archives->search($terme, $statut, $type, $acces, $rubriqueId, $page->offset(), $page->limit), $page->page, $page->limit, $this->presenter->ligne(...));
    }

    /**
     * @return array<string, mixed>
     */
    public function voir(int $id, Utilisateur $acteur): array
    {
        $archive = $this->archives->getById($id);
        $archive->getAcces() === AccesArchive::LIBRE || $this->habilite($acteur) || throw new ForbiddenException('Cette archive est à accès restreint : une autorisation est nécessaire.');

        return $this->detail($archive, $acteur);
    }

    /**
     * Classe une archive à classer, ou modifie le classement d'une archive déjà classée.
     *
     * @return array<string, mixed>
     */
    public function classer(int $id, ClasserRequest $d, Utilisateur $acteur): array
    {
        $archive = $this->archives->getById($id);
        $rubrique = $this->archives->getRubrique($d->rubriqueId);
        $rubrique->isActive() || throw new DomainException('Cette rubrique est désactivée.', 422);

        if ($archive->getStatut() === StatutArchive::A_CLASSER) {
            $this->engine->appliquer($archive, 'classer', $acteur);
        } elseif ($archive->getStatut() !== StatutArchive::CLASSEE) {
            throw new DomainException('Le classement de cette archive est figé.', 409);
        }
        $archive->classer($rubrique, $d->dureeAns, $d->acces);
        $this->archives->save($archive);
        $this->audit->log('archive.classee', 'Archive', $archive->getId(), ['rubrique' => $rubrique->getCode()]);

        return $this->detail($archive, $acteur);
    }

    /**
     * Décision à l'échéance : « conserver » (définitivement) ou « detruire » (motif obligatoire).
     *
     * @return array<string, mixed>
     */
    public function decider(int $id, string $action, Utilisateur $acteur, ?string $motif): array
    {
        $archive = $this->archives->getById($id);
        $archive->echeanceDepassee(new \DateTimeImmutable('today')) || throw new DomainException('La durée de conservation n\'est pas atteinte.', 409);
        $this->engine->appliquer($archive, $action, $acteur, $motif);
        $archive->noterDecision($motif);
        $this->archives->save($archive);
        $this->audit->log('archive.' . $action, 'Archive', $archive->getId(), ['reference' => $archive->getReference()]);

        return $this->detail($archive, $acteur);
    }

    /**
     * Numérise un lot de dossiers papier : chaque dossier devient une archive « à classer ».
     *
     * @return list<array<string, mixed>>
     */
    public function numeriserLot(LotRequest $d): array
    {
        $creees = [];
        foreach ($d->dossiers as $dossier) {
            $fichier = isset($dossier['fichierId']) ? $this->fichiers->getByUuid($dossier['fichierId']) : null;
            $archive = new Archive($this->numerotation->prochaine(TypeReference::ARCHIVE), TypeDossier::PAPIER, null, null, $dossier['titre'], null, $d->lot, null, $fichier);
            $this->archives->save($archive);
            $creees[] = $this->presenter->ligne($archive);
        }
        $this->audit->log('archive.lot_numerise', 'Archive', null, ['lot' => $d->lot, 'dossiers' => \count($creees)]);

        return $creees;
    }

    private function habilite(Utilisateur $acteur): bool
    {
        return $this->permissions->peut($acteur, ModuleCode::ARCHIVES, PermissionAction::ARCHIVER) || $this->delegations->aUnDesRoles($acteur, [RoleCode::DIRECTEUR, RoleCode::ADMIN]);
    }

    /**
     * @return array<string, mixed>
     */
    private function detail(Archive $archive, Utilisateur $acteur): array
    {
        $actions = array_map(static fn ($t) => $t->action, $this->engine->transitionsPossibles($archive, $acteur));
        if ($archive->getStatut() === StatutArchive::CLASSEE && !$archive->echeanceDepassee(new \DateTimeImmutable('today'))) {
            $actions = [];
        }
        $historique = array_map(static fn ($e) => [
            'de' => $e->getDe(), 'vers' => $e->getVers(), 'action' => $e->getAction(), 'acteur' => $e->getActeur()?->getNomComplet() ?? 'Système',
            'parDelegationDe' => $e->getParDelegationDe()?->getNomComplet(), 'commentaire' => $e->getCommentaire(), 'le' => $e->getSurvenuAt()->format(\DATE_ATOM),
        ], $this->historique->findBySujet($archive->codeCircuit(), (int) $archive->getId()));

        return $this->presenter->detail($archive, array_values(array_unique($actions)), $historique);
    }
}
