<?php

namespace App\Archive\Application\Service;

use App\Archive\Domain\Entity\Archive;
use App\Archive\Domain\Entity\Rubrique;
use App\Archive\Domain\Enum\TypeDossier;

/**
 * Met en forme archives et plan de classement pour l'API.
 */
class ArchivePresenter
{
    /**
     * @return array<string, mixed>
     */
    public function ligne(Archive $a): array
    {
        return [
            'id' => $a->getId(), 'reference' => $a->getReference(), 'sourceReference' => $a->getSourceReference(), 'titre' => $a->getTitre(), 'type' => $a->getTypeDossier()->value,
            'statut' => $a->getStatut()->value, 'acces' => $a->getAcces()->value, 'lot' => $a->getLot(),
            'rubriqueId' => $a->getRubrique()?->getId(), 'rubrique' => $a->getRubrique() ? $a->getRubrique()->getCode() . ' ' . $a->getRubrique()->getIntitule() : null,
            'verseLe' => $a->getVerseLe()->format('Y-m-d'), 'echeance' => $a->getEcheance()?->format('Y-m-d'), 'echeanceDepassee' => $a->echeanceDepassee(new \DateTimeImmutable('today')),
        ];
    }

    /**
     * @param list<string> $actions
     *
     * @return array<string, mixed>
     */
    public function detail(Archive $a, array $actions, array $historique): array
    {
        $fichier = $a->getFichier();

        return $this->ligne($a) + [
            'dureeAns' => $a->getDureeAns(), 'uniteOrigine' => $a->getUniteOrigine()?->getNom(), 'motifDecision' => $a->getMotifDecision(),
            'dossierOrigine' => $a->getSourceId() ? ['type' => $a->getTypeDossier()->value, 'id' => $a->getSourceId(), 'lien' => $this->lien($a)] : null,
            'fichier' => $fichier ? ['id' => (string) $fichier->getUuid(), 'nom' => $fichier->getNomOriginal(), 'mime' => $fichier->getMime(), 'taille' => $fichier->getTaille()] : null,
            'historique' => $historique, 'actions' => $actions,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rubrique(Rubrique $r): array
    {
        return ['id' => $r->getId(), 'code' => $r->getCode(), 'intitule' => $r->getIntitule(), 'parentId' => $r->getParent()?->getId(), 'dureeAns' => $r->getDureeAns(), 'actif' => $r->isActive()];
    }

    private function lien(Archive $a): ?string
    {
        return match ($a->getTypeDossier()) {
            TypeDossier::COURRIER => '/courriers/' . $a->getSourceId(),
            TypeDossier::RAPPORT => '/rapports/' . $a->getSourceId(),
            TypeDossier::PAPIER => null,
        };
    }
}
