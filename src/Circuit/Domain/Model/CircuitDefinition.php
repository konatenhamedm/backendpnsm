<?php

namespace App\Circuit\Domain\Model;

/**
 * Description d'un circuit de validation : un code et ses transitions.
 * Chaque module déclare ses circuits ; le moteur les découvre automatiquement.
 */
interface CircuitDefinition
{
    public function code(): string;

    /**
     * @return list<Transition>
     */
    public function transitions(): array;
}
