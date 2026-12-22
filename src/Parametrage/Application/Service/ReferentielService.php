<?php

namespace App\Parametrage\Application\Service;

use App\Parametrage\Domain\Entity\ValeurReferentiel;
use App\Parametrage\Domain\Enum\CodeReferentiel;
use App\Parametrage\Domain\Repository\ReferentielRepositoryInterface;
use App\Shared\Domain\Exception\DomainException;

/**
 * Accès aux référentiels : valeurs proposées, contrôle d'une valeur choisie, libellé d'une valeur ancienne.
 */
class ReferentielService
{
    /** @var array<string, array<string, ValeurReferentiel>> */
    private array $cache = [];

    public function __construct(private readonly ReferentielRepositoryInterface $repository)
    {
    }

    /**
     * Valeur à enregistrer sur un dossier : elle doit exister et être active.
     */
    public function exiger(CodeReferentiel $referentiel, string $code): ValeurReferentiel
    {
        $valeur = $this->valeur($referentiel, $code);
        if ($valeur === null || !$valeur->isActif()) {
            throw new DomainException(sprintf('%s : « %s » n\'est pas une valeur proposée.', $referentiel->libelle(), $code), 422);
        }

        return $valeur;
    }

    /** Libellé lisible, même pour une valeur désactivée ; le code lui-même si elle a disparu. */
    public function libelle(CodeReferentiel $referentiel, ?string $code): ?string
    {
        return $code === null ? null : ($this->valeur($referentiel, $code)?->getLibelle() ?? $code);
    }

    public function valeur(CodeReferentiel $referentiel, string $code): ?ValeurReferentiel
    {
        return $this->cache[$referentiel->value][$code] ??= $this->repository->findOneParCode($referentiel, $code);
    }

    /**
     * @return list<ValeurReferentiel>
     */
    public function liste(CodeReferentiel $referentiel, bool $actifsSeulement = true): array
    {
        return $this->repository->findParReferentiel($referentiel, $actifsSeulement);
    }

    /**
     * @param array<string, mixed>|null $meta
     */
    public function creer(CodeReferentiel $referentiel, string $code, string $libelle, int $ordre, ?array $meta): ValeurReferentiel
    {
        $this->repository->findOneParCode($referentiel, $code) === null || throw new DomainException(sprintf('Le code « %s » existe déjà.', $code), 409);
        $valeur = new ValeurReferentiel($referentiel, $code, $libelle, $ordre, $meta);
        $this->repository->save($valeur);
        $this->cache = [];

        return $valeur;
    }

    /**
     * @param array<string, mixed>|null $meta
     */
    public function modifier(CodeReferentiel $referentiel, int $id, string $libelle, int $ordre, bool $actif, ?array $meta): ValeurReferentiel
    {
        $valeur = $this->repository->getById($referentiel, $id);
        $valeur->modifier($libelle, $ordre, $actif, $meta);
        $this->repository->save($valeur);
        $this->cache = [];

        return $valeur;
    }

    /** Crée les valeurs préchargées manquantes, sans toucher à ce que le programme a modifié. */
    public function initialiser(): int
    {
        $crees = 0;
        foreach (CodeReferentiel::cases() as $referentiel) {
            $ordre = 0;
            foreach ($referentiel->valeursInitiales() as $code => [$libelle, $meta]) {
                ++$ordre;
                if ($this->repository->findOneParCode($referentiel, $code) === null) {
                    $this->repository->save(new ValeurReferentiel($referentiel, $code, $libelle, $ordre, $meta));
                    ++$crees;
                }
            }
        }
        $this->cache = [];

        return $crees;
    }
}
