<?php

namespace App\Personnel\Application\Service;

use App\Organisation\Application\DTO\Agent\AgentResponse;
use App\Parametrage\Application\Service\ParametreCle;
use App\Parametrage\Application\Service\ParametreService;
use App\Personnel\Domain\Entity\DemandeProfil;
use App\Personnel\Domain\Entity\EvenementDossier;
use App\Personnel\Domain\Entity\Stage;
use App\Organisation\Domain\Entity\Agent;

/**
 * Met en forme les éléments du module Personnel pour l'API.
 */
class PersonnelPresenter
{
    public function __construct(private readonly ParametreService $parametres)
    {
    }

    public function agent(Agent $agent): AgentResponse
    {
        return AgentResponse::from($agent, $this->parametres->getInt(ParametreCle::AGE_RETRAITE));
    }

    /**
     * @return array<string, mixed>
     */
    public function evenement(EvenementDossier $e): array
    {
        $piece = $e->getPiece();

        return [
            'id' => $e->getId(), 'type' => $e->getType()->value, 'libelle' => $e->getLibelle(), 'date' => $e->getDateEvenement()->format('Y-m-d'), 'detail' => $e->getDetail(),
            'piece' => $piece ? ['id' => (string) $piece->getUuid(), 'nom' => $piece->getNomOriginal(), 'mime' => $piece->getMime(), 'taille' => $piece->getTaille()] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function demande(DemandeProfil $d): array
    {
        return [
            'id' => $d->getId(), 'agentId' => $d->getAgent()->getId(), 'agent' => $d->getAgent()->getPrenoms() . ' ' . $d->getAgent()->getNom(),
            'statut' => $d->getStatut()->value, 'changements' => $d->getChangements(), 'motif' => $d->getMotif(),
            'traitePar' => $d->getTraitePar()?->getNomComplet(), 'traiteLe' => $d->getTraiteAt()?->format(\DATE_ATOM), 'creeLe' => $d->getCreatedAt()?->format(\DATE_ATOM),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function stage(Stage $s): array
    {
        $rapport = $s->getRapport();

        return [
            'id' => $s->getId(), 'nom' => $s->getNom(), 'prenoms' => $s->getPrenoms(), 'email' => $s->getEmail(), 'ecole' => $s->getEcole(), 'theme' => $s->getTheme(),
            'uniteId' => $s->getUnite()->getId(), 'unite' => $s->getUnite()->getNom(), 'encadrantId' => $s->getEncadrant()->getId(),
            'encadrant' => $s->getEncadrant()->getPrenoms() . ' ' . $s->getEncadrant()->getNom(), 'debut' => $s->getDebut()->format('Y-m-d'), 'fin' => $s->getFin()->format('Y-m-d'),
            'statut' => $s->getStatut()->value, 'compteId' => $s->getCompte()?->getId(),
            'rapport' => ['depose' => $rapport !== null, 'deposeLe' => $s->getRapportDeposeAt()?->format(\DATE_ATOM),
                'fichier' => $rapport ? ['id' => (string) $rapport->getUuid(), 'nom' => $rapport->getNomOriginal(), 'mime' => $rapport->getMime(), 'taille' => $rapport->getTaille()] : null],
        ];
    }
}
