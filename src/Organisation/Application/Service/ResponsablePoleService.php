<?php

namespace App\Organisation\Application\Service;

use App\Organisation\Domain\Entity\Agent;
use App\Organisation\Domain\Entity\Unite;
use App\Organisation\Domain\Enum\UniteType;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Entity\UtilisateurRole;
use App\Security\Domain\Enum\RoleCode;
use App\Security\Domain\Repository\RoleRepositoryInterface;
use App\Security\Domain\Repository\UtilisateurRepositoryInterface;

/**
 * Garde le rôle « Responsable de pôle » aligné sur la désignation du responsable dans l'organisation :
 * le nouveau responsable reçoit le rôle sur son pôle, l'ancien le perd (s'il n'est pas devenu responsable d'un autre pôle).
 */
class ResponsablePoleService
{
    public function __construct(
        private readonly RoleRepositoryInterface $roles,
        private readonly UtilisateurRepositoryInterface $utilisateurs,
    ) {
    }

    public function synchroniser(Unite $pole, ?Agent $ancien, ?Agent $nouveau): void
    {
        if ($pole->getType() !== UniteType::POLE_TECHNIQUE || $ancien?->getId() === $nouveau?->getId()) {
            return;
        }
        if (($compte = $ancien?->getCompte()) !== null) {
            $this->retirer($compte, $pole);
        }
        if (($compte = $nouveau?->getCompte()) !== null) {
            $this->accorder($compte, $pole);
        }
    }

    private function accorder(Utilisateur $compte, Unite $pole): void
    {
        foreach ($compte->getAttributions() as $a) {
            if ($a->getRole()->getCode() === RoleCode::RESP_POLE && $a->getDateFin() === null && ($a->getUnite() === null || $a->getUnite() === $pole)) {
                return;
            }
        }
        $role = $this->roles->findOneByCode(RoleCode::RESP_POLE);
        if ($role === null) {
            return;
        }
        $compte->remplacerAttributions([...$compte->getAttributions()->toArray(), new UtilisateurRole($compte, $role, null, null, $pole)]);
        $this->utilisateurs->save($compte);
    }

    private function retirer(Utilisateur $compte, Unite $pole): void
    {
        $restantes = array_values(array_filter($compte->getAttributions()->toArray(), static fn (UtilisateurRole $a) => !($a->getRole()->getCode() === RoleCode::RESP_POLE && $a->getUnite() === $pole)));
        if (\count($restantes) !== $compte->getAttributions()->count()) {
            $compte->remplacerAttributions($restantes);
            $this->utilisateurs->save($compte);
        }
    }
}
