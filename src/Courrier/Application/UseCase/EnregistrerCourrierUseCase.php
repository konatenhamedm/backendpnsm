<?php

namespace App\Courrier\Application\UseCase;

use App\Courrier\Application\DTO\CourrierDetailResponse;
use App\Courrier\Application\DTO\EnregistrerCourrierRequest;
use App\Courrier\Application\Service\CourrierPresenter;
use App\Courrier\Domain\Entity\Courrier;
use App\Courrier\Domain\Repository\CourrierRepositoryInterface;
use App\Fichier\Domain\Repository\FichierRepositoryInterface;
use App\Security\Application\Service\AuditLogger;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Application\Service\NumerotationService;
use App\Shared\Domain\Enum\TypeReference;

/**
 * Enregistre un courrier arrivé : le scan est obligatoire, la référence PNSM/ARR/AAAA/NNNNN est automatique.
 */
class EnregistrerCourrierUseCase
{
    public function __construct(
        private readonly CourrierRepositoryInterface $courriers,
        private readonly FichierRepositoryInterface $fichiers,
        private readonly NumerotationService $numerotation,
        private readonly CourrierPresenter $presenter,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(EnregistrerCourrierRequest $d, Utilisateur $acteur): CourrierDetailResponse
    {
        $courrier = Courrier::arrive(
            $this->numerotation->prochaine(TypeReference::COURRIER_ARRIVE),
            $d->type, $d->source, $d->priorite, $d->confidentiel, $d->objet, $d->expediteur,
            $d->referenceExterne, $d->dateOrigine, $d->nombrePieces, $this->fichiers->getByUuid($d->fichierId), $acteur,
        );

        $this->courriers->save($courrier);
        $this->audit->log('courrier.enregistre', 'Courrier', $courrier->getId(), ['reference' => $courrier->getReference()]);

        return $this->presenter->detail($courrier, $acteur);
    }
}
