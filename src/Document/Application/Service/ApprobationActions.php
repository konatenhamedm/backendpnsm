<?php

namespace App\Document\Application\Service;

use App\Circuit\Application\Service\CircuitEngine;
use App\Document\Domain\Entity\Attestation;
use App\Document\Domain\Entity\BonCommande;
use App\Security\Application\Service\PermissionChecker;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction as P;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\ForbiddenException;

/**
 * Règles des attestations et bons de commande, en plus de la matrice et du circuit : qui soumet, qui vise, qui signe.
 */
class ApprobationActions
{
    /** Droit de la matrice exigé par action (null : le rôle du circuit suffit). */
    private const DROITS = ['soumettre_visa' => P::CREER, 'viser' => P::VALIDER, 'signer' => P::SIGNER, 'rejeter' => null];

    public function __construct(
        private readonly CircuitEngine $engine,
        private readonly PermissionChecker $permissions,
    ) {
    }

    public function executer(Attestation|BonCommande $piece, string $action, Utilisateur $acteur, ?string $motif): void
    {
        $this->autoriser($piece, $action, $acteur);
        $this->engine->appliquer($piece, $action, $acteur, $motif);
        match ($action) {
            'signer' => $piece->signer($acteur),
            'rejeter' => $piece->noterRejet($motif),
            default => null,
        };
    }

    /**
     * @return list<string>
     */
    public function disponibles(Attestation|BonCommande $piece, Utilisateur $acteur): array
    {
        $actions = [];
        foreach ($this->engine->transitionsPossibles($piece, $acteur) as $transition) {
            try {
                $this->autoriser($piece, $transition->action, $acteur);
                $actions[] = $transition->action;
            } catch (ForbiddenException) {
            }
        }

        return array_values(array_unique($actions));
    }

    private function autoriser(Attestation|BonCommande $piece, string $action, Utilisateur $acteur): void
    {
        \array_key_exists($action, self::DROITS) || throw new DomainException('Action inconnue.', 404);
        $droit = self::DROITS[$action];
        $droit === null || $this->permissions->peut($acteur, ModuleCode::DOCUMENTS, $droit) || throw new ForbiddenException();
        $action !== 'soumettre_visa' || $piece->getCreateur() === $acteur || throw new ForbiddenException('Seul le rédacteur soumet sa pièce.');
    }
}
