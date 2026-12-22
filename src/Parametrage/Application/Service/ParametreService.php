<?php

namespace App\Parametrage\Application\Service;

use App\Parametrage\Domain\Entity\Parametre;
use App\Parametrage\Domain\Repository\ParametreRepositoryInterface;

/**
 * Accès typé aux réglages. Une valeur absente de la base retombe sur son défaut.
 */
class ParametreService
{
    /** @var array<string, string>|null */
    private ?array $cache = null;

    public function __construct(private readonly ParametreRepositoryInterface $repository)
    {
    }

    public function get(ParametreCle $cle): string
    {
        return $this->valeurs()[$cle->value] ?? $cle->defaut();
    }

    public function getInt(ParametreCle $cle): int
    {
        return (int) $this->get($cle);
    }

    public function getBool(ParametreCle $cle): bool
    {
        return filter_var($this->get($cle), FILTER_VALIDATE_BOOLEAN);
    }

    public function set(ParametreCle $cle, string $valeur): Parametre
    {
        $parametre = $this->repository->findOneByCle($cle->value)
            ?? new Parametre($cle->value, $valeur, $cle->description());
        $parametre->setValeur($valeur);
        $this->repository->save($parametre);
        $this->cache = null;

        return $parametre;
    }

    /**
     * Crée les réglages manquants avec leur valeur par défaut (sans toucher aux existants).
     */
    public function initialiser(): int
    {
        $crees = 0;
        foreach (ParametreCle::cases() as $cle) {
            if ($this->repository->findOneByCle($cle->value) === null) {
                $this->repository->save(new Parametre($cle->value, $cle->defaut(), $cle->description()));
                ++$crees;
            }
        }
        $this->cache = null;

        return $crees;
    }

    /**
     * @return array<string, string>
     */
    private function valeurs(): array
    {
        if ($this->cache === null) {
            $this->cache = [];
            foreach ($this->repository->findAllOrdered() as $parametre) {
                $this->cache[$parametre->getCle()] = $parametre->getValeur();
            }
        }

        return $this->cache;
    }
}
