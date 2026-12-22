<?php

namespace App\Document\Application\Service;

use App\Document\Domain\Entity\Document;
use App\Document\Domain\Entity\DocumentVersion;
use App\Document\Domain\Entity\NoteService;
use App\Parametrage\Application\Service\ReferentielService;
use App\Parametrage\Domain\Enum\CodeReferentiel;

/**
 * Met en forme documents et notes de service pour l'API.
 */
class DocumentPresenter
{
    public function __construct(private readonly ReferentielService $referentiels)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function document(Document $d, bool $avecVersions = false): array
    {
        $courante = $d->versionCourante();
        $ligne = [
            'id' => $d->getId(), 'titre' => $d->getTitre(), 'categorie' => $d->getCategorie(), 'categorieLibelle' => $this->referentiels->libelle(CodeReferentiel::CATEGORIE_DOCUMENT, $d->getCategorie()),
            'description' => $d->getDescription(), 'acces' => $d->getAcces()->value, 'uniteId' => $d->getUnite()?->getId(), 'unite' => $d->getUnite()?->getNom(), 'modele' => $d->estModele(),
            'version' => $courante?->getNumero(), 'fichier' => $courante ? $this->fichier($courante) : null, 'misAJourLe' => ($courante?->getCreatedAt() ?? $d->getCreatedAt())?->format(\DATE_ATOM),
        ];

        return $avecVersions ? $ligne + ['versions' => array_values($d->getVersions()->map(fn (DocumentVersion $v) => [
            'numero' => $v->getNumero(), 'commentaire' => $v->getCommentaire(), 'deposePar' => $v->getDepotePar()?->getNomComplet(), 'le' => $v->getCreatedAt()?->format(\DATE_ATOM), 'fichier' => $this->fichier($v),
        ])->toArray())] : $ligne;
    }

    /**
     * @return array<string, mixed>
     */
    public function noteLigne(NoteService $n): array
    {
        $accuses = $n->getAccuses();
        $lus = $accuses->filter(static fn ($a) => $a->getLuLe() !== null)->count();

        return [
            'id' => $n->getId(), 'reference' => $n->getReference(), 'titre' => $n->getTitre(), 'statut' => $n->getStatut()->value,
            'redacteur' => $n->getCreateur()?->getNomComplet(), 'signeLe' => $n->getSigneAt()?->format(\DATE_ATOM), 'publieLe' => $n->getPublieAt()?->format(\DATE_ATOM),
            'accuses' => ['lus' => $lus, 'total' => $accuses->count()],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function fichier(DocumentVersion $v): array
    {
        $f = $v->getFichier();

        return ['id' => (string) $f->getUuid(), 'nom' => $f->getNomOriginal(), 'mime' => $f->getMime(), 'taille' => $f->getTaille()];
    }
}
