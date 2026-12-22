<?php

namespace App\Annuaire\Application\UseCase;

use App\Annuaire\Application\DTO\OrganismeResponse;
use App\Annuaire\Application\DTO\SaveOrganismeRequest;
use App\Annuaire\Domain\Entity\Organisme;
use App\Annuaire\Domain\Repository\OrganismeRepositoryInterface;
use App\Parametrage\Application\Service\ReferentielService;
use App\Parametrage\Domain\Enum\CodeReferentiel;
use App\Security\Application\Service\AuditLogger;

/**
 * Ajoute une organisation à l'annuaire (id null) ou la modifie, y compris pour la désactiver.
 */
class SaveOrganismeUseCase
{
    public function __construct(
        private readonly OrganismeRepositoryInterface $organismes,
        private readonly ReferentielService $referentiels,
        private readonly ConsulterAnnuaireUseCase $annuaire,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(?int $id, SaveOrganismeRequest $d): OrganismeResponse
    {
        $organisme = $id === null ? null : $this->organismes->getById($id);
        $organisme === null || $organisme->getType() === $d->type || $this->referentiels->exiger(CodeReferentiel::TYPE_ORGANISATION, $d->type);
        $organisme !== null || $this->referentiels->exiger(CodeReferentiel::TYPE_ORGANISATION, $d->type);

        $champs = [$d->nom, $d->sigle ?: null, $d->type, $d->pointFocal ?: null, $d->fonction ?: null, $d->email ?: null, $d->telephone ?: null, $d->adresse ?: null];
        $organisme = $organisme?->modifier(...$champs) ?? new Organisme(...$champs);
        $organisme->setIsActive($d->actif);

        $this->organismes->save($organisme);
        $this->audit->log($id === null ? 'annuaire.cree' : 'annuaire.modifie', 'Organisme', $organisme->getId(), ['nom' => $organisme->getNom()]);

        return $this->annuaire->reponse($organisme);
    }
}
