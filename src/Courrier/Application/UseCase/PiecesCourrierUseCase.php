<?php

namespace App\Courrier\Application\UseCase;

use App\Courrier\Application\DTO\PieceCourrierRequest;
use App\Courrier\Application\Service\VisibiliteService;
use App\Courrier\Domain\Entity\CourrierPiece;
use App\Courrier\Domain\Enum\StatutCourrier;
use App\Courrier\Domain\Repository\CourrierPieceRepositoryInterface;
use App\Courrier\Domain\Repository\CourrierRepositoryInterface;
use App\Fichier\Domain\Entity\Fichier;
use App\Fichier\Domain\Repository\FichierRepositoryInterface;
use App\Security\Application\Service\AuditLogger;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\NotFoundException;

/**
 * Pièces versionnées d'un courrier : visibles par ceux qui voient le courrier, jamais écrasées ni supprimées.
 */
class PiecesCourrierUseCase
{
    private const FIGES = [StatutCourrier::ARCHIVE, StatutCourrier::ANNULE, StatutCourrier::CLASSE_SANS_SUITE];

    public function __construct(
        private readonly CourrierRepositoryInterface $courriers,
        private readonly CourrierPieceRepositoryInterface $pieces,
        private readonly FichierRepositoryInterface $fichiers,
        private readonly VisibiliteService $visibilite,
        private readonly AuditLogger $audit,
    ) {
    }

    /**
     * Une entrée par libellé, avec toutes ses versions (la plus récente en premier).
     *
     * @return list<array<string, mixed>>
     */
    public function lister(int $courrierId, Utilisateur $acteur): array
    {
        $courrier = $this->courriers->getVisible($courrierId, $this->visibilite->pour($acteur));
        $groupes = [];
        foreach ($this->pieces->duCourrier($courrier) as $p) {
            $groupes[mb_strtolower($p->getLibelle())]['libelle'] = $p->getLibelle();
            $groupes[mb_strtolower($p->getLibelle())]['versions'][] = [
                'id' => $p->getId(), 'version' => $p->getVersion(), 'motif' => $p->getMotif(),
                'nom' => $p->getFichier()->getNomOriginal(), 'mime' => $p->getFichier()->getMime(), 'taille' => $p->getFichier()->getTaille(),
                'auteur' => $p->getAuteur()->getNomComplet(), 'le' => $p->getCreatedAt()?->format(\DATE_ATOM),
            ];
        }

        return array_values(array_map(static function (array $g) {
            $g['versions'] = array_reverse($g['versions']);
            $g['derniere'] = $g['versions'][0]['version'];

            return $g;
        }, $groupes));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function deposer(int $courrierId, PieceCourrierRequest $d, Utilisateur $acteur): array
    {
        $courrier = $this->courriers->getVisible($courrierId, $this->visibilite->pour($acteur));
        in_array($courrier->getStatut(), self::FIGES, true) && throw new DomainException('Ce courrier est figé : on ne peut plus lui ajouter de pièce.', 409);
        $libelle = trim($d->libelle);
        $derniere = $this->pieces->derniereVersion($courrier, $libelle);
        $derniere > 0 && !trim((string) $d->motif) && throw new DomainException('Indiquez ce qui change dans cette nouvelle version.', 422);
        $piece = new CourrierPiece($courrier, $this->fichiers->getByUuid($d->fichierId), $libelle, $derniere + 1, $derniere > 0 ? trim((string) $d->motif) : null, $acteur);
        $this->pieces->save($piece);
        $this->audit->log('courrier.piece_versionnee', 'Courrier', $courrierId, ['piece' => $libelle, 'version' => $derniere + 1]);

        return $this->lister($courrierId, $acteur);
    }

    public function fichier(int $courrierId, int $pieceId, Utilisateur $acteur): Fichier
    {
        $courrier = $this->courriers->getVisible($courrierId, $this->visibilite->pour($acteur));
        $piece = $this->pieces->getById($pieceId);
        $piece->getCourrier()->getId() === $courrier->getId() || throw new NotFoundException('Pièce du courrier', $pieceId);

        return $piece->getFichier();
    }
}
