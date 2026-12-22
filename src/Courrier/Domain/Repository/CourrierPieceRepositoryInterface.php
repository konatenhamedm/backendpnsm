<?php

namespace App\Courrier\Domain\Repository;

use App\Courrier\Domain\Entity\Courrier;
use App\Courrier\Domain\Entity\CourrierPiece;

interface CourrierPieceRepositoryInterface
{
    public function getById(int $id): CourrierPiece;

    /**
     * @return list<CourrierPiece> du libellé le plus ancien au plus récent, versions croissantes
     */
    public function duCourrier(Courrier $courrier): array;

    public function derniereVersion(Courrier $courrier, string $libelle): int;

    public function save(CourrierPiece $piece): void;
}
