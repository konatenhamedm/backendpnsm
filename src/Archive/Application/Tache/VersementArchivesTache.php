<?php

namespace App\Archive\Application\Tache;

use App\Archive\Domain\Entity\Archive;
use App\Archive\Domain\Enum\TypeDossier;
use App\Archive\Domain\Repository\ArchiveRepositoryInterface;
use App\Archive\Domain\Repository\DossiersAVerserInterface;
use App\Circuit\Application\Service\CircuitEngine;
use App\Courrier\Domain\Entity\Courrier;
use App\Notification\Application\Service\Notifier;
use App\Notification\Domain\Enum\RubriqueNotification;
use App\Planification\Domain\Model\TacheAutomatique;
use App\Rapport\Domain\Entity\Rapport;
use App\Security\Application\Service\DestinatairesService;
use App\Security\Domain\Enum\RoleCode;
use App\Shared\Application\Service\NumerotationService;
use App\Shared\Domain\Enum\TypeReference;

/**
 * Toutes les heures, verse aux archives les dossiers clôturés, en attente de leur code de classement.
 * Le dossier d'origine passe à « archivé » : il ne se modifie plus, sa référence et son historique restent.
 */
final class VersementArchivesTache implements TacheAutomatique
{
    public function __construct(
        private readonly DossiersAVerserInterface $dossiers,
        private readonly ArchiveRepositoryInterface $archives,
        private readonly CircuitEngine $engine,
        private readonly NumerotationService $numerotation,
        private readonly DestinatairesService $roles,
        private readonly Notifier $notifier,
    ) {
    }

    public function code(): string
    {
        return 'versement_archives';
    }

    public function libelle(): string
    {
        return 'Versement aux archives';
    }

    public function frequence(): string
    {
        return '0 * * * *';
    }

    public function executer(): int
    {
        $verses = 0;
        foreach ($this->dossiers->courriersClotures() as $courrier) {
            $this->verser($courrier, new Archive(
                $this->numerotation->prochaine(TypeReference::ARCHIVE), TypeDossier::COURRIER, $courrier->getId(), $courrier->getReference(), $courrier->getObjet(),
                trim($courrier->getObjet() . ' ' . $courrier->getCorps() . ' ' . $courrier->getCorrespondant()), null, $courrier->getUniteEmettrice(), $courrier->getScan(),
            ));
            ++$verses;
        }
        foreach ($this->dossiers->rapportsValides() as $rapport) {
            $this->verser($rapport, new Archive(
                $this->numerotation->prochaine(TypeReference::ARCHIVE), TypeDossier::RAPPORT, $rapport->getId(), $rapport->getReference(), $rapport->getTitre(), $rapport->getTitre(), null, $rapport->getUnite(), null,
            ));
            ++$verses;
        }
        if ($verses > 0) {
            $this->notifier->envoyer($this->roles->pourRoles([RoleCode::ARCHIVISTE]), RubriqueNotification::DOCUMENT, 'Dossiers versés aux archives',
                sprintf('%d dossier(s) attendent leur code de classement.', $verses), '/archives?onglet=a_classer');
            $this->notifier->flush();
        }

        return $verses;
    }

    private function verser(Courrier|Rapport $dossier, Archive $archive): void
    {
        $this->archives->save($archive);
        $this->engine->appliquerSysteme($dossier, 'archiver');
    }
}
