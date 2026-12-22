<?php

namespace App\Document\Application\Service;

use App\Circuit\Application\Service\CircuitEngine;
use App\Document\Domain\Entity\NoteService;
use App\Organisation\Domain\Repository\AgentRepositoryInterface;
use App\Security\Application\Service\PermissionChecker;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction as P;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\ForbiddenException;

/**
 * Règles d'une note précise, en plus de la matrice et du circuit : qui soumet, comment on publie.
 */
class NoteServiceActions
{
    /** Droit de la matrice exigé par action (null : le rôle du circuit suffit). */
    private const DROITS = ['soumettre_visa' => P::CREER, 'signer' => P::SIGNER, 'rejeter' => null, 'publier' => null, 'abroger' => P::SIGNER];

    public function __construct(
        private readonly CircuitEngine $engine,
        private readonly PermissionChecker $permissions,
        private readonly AgentRepositoryInterface $agents,
    ) {
    }

    public function executer(NoteService $note, string $action, Utilisateur $acteur, ?string $motif): void
    {
        $this->autoriser($note, $action, $acteur);
        $this->engine->appliquer($note, $action, $acteur, $motif);

        match ($action) {
            'signer' => $note->signer($acteur),
            'publier' => $note->publier($this->destinataires($note)),
            'abroger' => $note->noterAbrogation($motif),
            default => null,
        };
    }

    /**
     * @return list<string>
     */
    public function disponibles(NoteService $note, Utilisateur $acteur): array
    {
        $actions = [];
        foreach ($this->engine->transitionsPossibles($note, $acteur) as $transition) {
            try {
                $this->autoriser($note, $transition->action, $acteur);
                $actions[] = $transition->action;
            } catch (ForbiddenException) {
            }
        }

        return array_values(array_unique($actions));
    }

    private function autoriser(NoteService $note, string $action, Utilisateur $acteur): void
    {
        \array_key_exists($action, self::DROITS) || throw new DomainException('Action inconnue.', 404);
        $droit = self::DROITS[$action];
        $droit === null || $this->permissions->peut($acteur, ModuleCode::DOCUMENTS, $droit) || throw new ForbiddenException();
        $action !== 'soumettre_visa' || $note->getCreateur() === $acteur || throw new ForbiddenException('Seul le rédacteur soumet sa note.');
    }

    /**
     * Comptes actifs des pôles visés (tout le personnel si aucun pôle n'est choisi).
     *
     * @return list<Utilisateur>
     */
    private function destinataires(NoteService $note): array
    {
        $uniteIds = $note->getUniteIds();
        $comptes = [];
        foreach ($this->agents->findPortee($uniteIds === [] ? null : $uniteIds, null) as $agent) {
            $compte = $agent->getCompte();
            if ($compte !== null && $compte->isActive()) {
                $comptes[$compte->getId()] = $compte;
            }
        }

        return array_values($comptes);
    }
}
