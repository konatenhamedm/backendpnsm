<?php

namespace App\Document\Application\UseCase;

use App\Document\Application\DTO\SaveDocumentRequest;
use App\Document\Application\DTO\VersionRequest;
use App\Document\Application\Service\DocumentPresenter;
use App\Document\Domain\Entity\Document;
use App\Document\Domain\Entity\DocumentVersion;
use App\Document\Domain\Enum\AccesDocument;
use App\Document\Domain\Repository\DocumentRepositoryInterface;
use App\Fichier\Domain\Repository\FichierRepositoryInterface;
use App\Organisation\Application\Service\PerimetreService;
use App\Organisation\Domain\Repository\UniteRepositoryInterface;
use App\Parametrage\Application\Service\ReferentielService;
use App\Parametrage\Domain\Enum\CodeReferentiel;
use App\Security\Application\Service\AuditLogger;
use App\Security\Application\Service\DelegationService;
use App\Security\Application\Service\PermissionChecker;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction;
use App\Security\Domain\Enum\RoleCode;
use App\Shared\Application\Service\Page;
use App\Shared\Application\Service\PageRequest;
use App\Shared\Domain\Exception\ForbiddenException;

/**
 * Bibliothèque et modèles officiels : consultation selon l'accès défini par document, dépôt et nouvelles versions.
 */
class BibliothequeUseCase
{
    public function __construct(
        private readonly DocumentRepositoryInterface $documents,
        private readonly UniteRepositoryInterface $unites,
        private readonly FichierRepositoryInterface $fichiers,
        private readonly ReferentielService $referentiels,
        private readonly PermissionChecker $permissions,
        private readonly PerimetreService $perimetre,
        private readonly DelegationService $delegations,
        private readonly DocumentPresenter $presenter,
        private readonly AuditLogger $audit,
    ) {
    }

    public function lister(Utilisateur $acteur, PageRequest $page, bool $modeles, ?string $categorie, ?string $terme): Page
    {
        $portee = $this->perimetre->portee($acteur);
        $toutVoir = $this->permissions->peut($acteur, ModuleCode::DOCUMENTS, PermissionAction::CREER) || $portee->programme;
        $direction = $this->delegations->aUnDesRoles($acteur, [RoleCode::DIRECTEUR, RoleCode::ADJOINT, RoleCode::ADMIN]);

        return Page::fromPaginator(
            $this->documents->search($modeles, $categorie, $terme, $toutVoir ? null : $portee->uniteIds, $direction, $page->offset(), $page->limit),
            $page->page, $page->limit, $this->presenter->document(...),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function voir(Utilisateur $acteur, int $id): array
    {
        $document = $this->documents->getById($id);
        $this->controlerAcces($acteur, $document);

        return $this->presenter->document($document, true);
    }

    /**
     * @return array<string, mixed>
     */
    public function enregistrer(?int $id, SaveDocumentRequest $d, Utilisateur $acteur): array
    {
        $unite = $d->uniteId !== null ? $this->unites->getById($d->uniteId) : null;
        $document = $id === null ? null : $this->documents->getById($id);
        $document !== null && $document->getCategorie() === $d->categorie || $this->referentiels->exiger(CodeReferentiel::CATEGORIE_DOCUMENT, $d->categorie);

        if ($document === null) {
            $document = new Document($d->titre, $d->categorie, $d->description, $d->acces, $unite, $d->modele);
            $d->fichierId === null || $this->ajouterVersionA($document, $d->fichierId, null, $acteur);
        } else {
            $document->modifier($d->titre, $d->categorie, $d->description, $d->acces, $unite);
        }
        $this->documents->save($document);
        $this->audit->log($id === null ? 'document.depose' : 'document.modifie', 'Document', $document->getId(), ['titre' => $document->getTitre()]);

        return $this->presenter->document($document, true);
    }

    /**
     * @return array<string, mixed>
     */
    public function nouvelleVersion(int $id, VersionRequest $d, Utilisateur $acteur): array
    {
        $document = $this->documents->getById($id);
        $this->ajouterVersionA($document, $d->fichierId, $d->commentaire, $acteur);
        $this->documents->save($document);
        $this->audit->log('document.version', 'Document', $document->getId(), ['version' => $document->versionCourante()?->getNumero()]);

        return $this->presenter->document($document, true);
    }

    private function ajouterVersionA(Document $document, string $fichierId, ?string $commentaire, Utilisateur $acteur): void
    {
        $document->ajouterVersion(new DocumentVersion($document, $this->fichiers->getByUuid($fichierId), $commentaire, $acteur));
        // La nouvelle version passe en tête : l'ordre des versions est rechargé depuis la base.
    }

    private function controlerAcces(Utilisateur $acteur, Document $document): void
    {
        $portee = $this->perimetre->portee($acteur);
        $autorise = match ($document->getAcces()) {
            AccesDocument::TOUS => true,
            AccesDocument::POLE => $portee->couvreUnite($document->getUnite()?->getId()),
            AccesDocument::DIRECTION => $this->delegations->aUnDesRoles($acteur, [RoleCode::DIRECTEUR, RoleCode::ADJOINT, RoleCode::ADMIN]),
        };
        $autorise || $this->permissions->peut($acteur, ModuleCode::DOCUMENTS, PermissionAction::CREER) || throw new ForbiddenException('Ce document est réservé.');
    }
}
