<?php

namespace App\Shared\Domain\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Dernier numéro attribué par type de dossier et par année (la numérotation repart de 1 chaque année).
 * Elle n'est incrémentée que par NumerotationService.
 */
#[ORM\Entity]
#[ORM\Table(name: 'sequence_numerotation')]
class SequenceNumerotation
{
    #[ORM\Id]
    #[ORM\Column(length: 10)]
    private string $code;

    #[ORM\Id]
    #[ORM\Column]
    private int $annee;

    #[ORM\Column]
    private int $valeur = 0;
}
