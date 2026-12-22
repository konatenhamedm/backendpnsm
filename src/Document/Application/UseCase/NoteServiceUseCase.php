<?php

namespace App\Document\Application\UseCase;

use App\Circuit\Domain\Repository\EtapeCircuitRepositoryInterface;
use App\Document\Application\DTO\SaveNoteRequest;
use App\Document\Application\Service\DocumentPresenter;
use App\Document\Application\Service\NoteServiceActions;
use App\Document\Domain\Entity\NoteService;
use App\Document\Domain\Enum\StatutNote;
use App\Document\Domain\Repository\NoteServiceRepositoryInterface;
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
use App\Shared\Domain\Exception\ForbiddenException;

/**
 * Notes de service : rédaction, circuit (visa, signature, publication, abrogation) et accusés de lecture.
 */
class NoteServiceUseCase
{
    private const ROLES_SUIVI = [RoleCode::DIRECTEUR, RoleCode::ADJOINT, RoleCode::SECR_CENTRAL, RoleCode::ADMIN];

    public function __construct(
        private readonly NoteServiceRepositoryInterface $notes,
        private readonly NoteServiceActions $actions,
        private readonly NumerotationService $numerotation,
        private readonly EtapeCircuitRepositoryInterface $historique,
        private readonly PermissionChecker $permissions,
        private readonly DelegationService $delegations,
        private readonly DocumentPresenter $presenter,
        private readonly AuditLogger $audit,
    ) {
    }

    public function lister(Utilisateur $acteur, PageRequest $page, string $onglet, ?StatutNote $statut, ?string $terme): Page
    {
        return Page::fromPaginator($this->notes->search($onglet, $statut, $terme, (int) $acteur->getId(), $this->voitTout($acteur), $page->offset(), $page->limit),
            $page->page, $page->limit, $this->presenter->noteLigne(...));
    }

    /**
     * @return array<string, mixed>
     */
    public function voir(int $id, Utilisateur $acteur): array
    {
        $note = $this->charger($id, $acteur);

        return $this->detail($note, $acteur);
    }

    /**
     * @return array<string, mixed>
     */
    public function enregistrer(?int $id, SaveNoteRequest $d, Utilisateur $acteur): array
    {
        $uniteIds = array_values(array_unique(array_map('intval', $d->uniteIds)));
        if ($id === null) {
            $note = new NoteService($this->numerotation->prochaine(TypeReference::NOTE_SERVICE), $d->titre, $d->corps, $uniteIds, $acteur);
        } else {
            $note = $this->notes->getById($id);
            $note->getCreateur() === $acteur || throw new ForbiddenException('Seul le rédacteur modifie son brouillon.');
            $note->rediger($d->titre, $d->corps, $uniteIds);
        }
        $this->notes->save($note);
        $this->audit->log($id === null ? 'note.creee' : 'note.modifiee', 'NoteService', $note->getId(), ['reference' => $note->getReference()]);

        return $this->detail($note, $acteur);
    }

    /**
     * @return array<string, mixed>
     */
    public function action(int $id, string $action, Utilisateur $acteur, ?string $motif): array
    {
        $note = $this->charger($id, $acteur);
        $this->actions->executer($note, $action, $acteur, $motif);
        $this->notes->save($note);
        $this->audit->log('note.' . $action, 'NoteService', $note->getId(), ['reference' => $note->getReference()]);

        return $this->detail($note, $acteur);
    }

    /**
     * @return array<string, mixed>
     */
    public function accuserLecture(int $id, Utilisateur $acteur): array
    {
        $note = $this->charger($id, $acteur);
        $note->accuserLecture($acteur);
        $this->notes->save($note);

        return $this->detail($note, $acteur);
    }

    /** Note que ce compte a le droit de voir (pour l'éditer en PDF). */
    public function visible(int $id, Utilisateur $acteur): NoteService
    {
        return $this->charger($id, $acteur);
    }

    private function charger(int $id, Utilisateur $acteur): NoteService
    {
        $note = $this->notes->getById($id);
        $this->voitTout($acteur) || ($note->getStatut()->estDiffusee() && $note->estDestinataire($acteur)) || $note->getCreateur() === $acteur || throw new ForbiddenException('Cette note ne vous est pas destinée.');

        return $note;
    }

    private function voitTout(Utilisateur $acteur): bool
    {
        return $this->permissions->peut($acteur, ModuleCode::DOCUMENTS, PermissionAction::CREER) || $this->delegations->aUnDesRoles($acteur, self::ROLES_SUIVI);
    }

    /**
     * @return array<string, mixed>
     */
    private function detail(NoteService $n, Utilisateur $acteur): array
    {
        $suivi = $this->voitTout($acteur) || $n->getCreateur() === $acteur;
        $accuses = $n->getAccuses();
        $moi = $accuses->filter(static fn ($a) => $a->getUtilisateur() === $acteur)->first() ?: null;

        return [
            'note' => $this->presenter->noteLigne($n), 'corps' => $n->getCorps(), 'uniteIds' => $n->getUniteIds(), 'motifAbrogation' => $n->getMotifAbrogation(),
            'signature' => $n->getSignePar() ? ['par' => $n->getSignePar()->getNomComplet(), 'le' => $n->getSigneAt()?->format(\DATE_ATOM), 'code' => $n->getCodeVerification()] : null,
            'luParMoi' => $moi?->getLuLe() !== null, 'peutAccuser' => $moi !== null && $moi->getLuLe() === null && $n->getStatut() === StatutNote::PUBLIEE,
            'destinataires' => $suivi ? array_values($accuses->map(static fn ($a) => ['nom' => $a->getUtilisateur()->getNomComplet(), 'luLe' => $a->getLuLe()?->format(\DATE_ATOM)])->toArray()) : null,
            'historique' => array_map(static fn ($e) => [
                'de' => $e->getDe(), 'vers' => $e->getVers(), 'action' => $e->getAction(), 'acteur' => $e->getActeur()?->getNomComplet() ?? 'Système',
                'parDelegationDe' => $e->getParDelegationDe()?->getNomComplet(), 'commentaire' => $e->getCommentaire(), 'le' => $e->getSurvenuAt()->format(\DATE_ATOM),
            ], $this->historique->findBySujet($n->codeCircuit(), (int) $n->getId())),
            'actions' => $this->actions->disponibles($n, $acteur),
        ];
    }
}
