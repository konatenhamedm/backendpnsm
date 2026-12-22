<?php

namespace App\Shared\Application\Service;

use App\Shared\Domain\Enum\TypeReference;
use Doctrine\DBAL\Connection;

/**
 * Attribue les références uniques (PNSM/ARR/2026/00001). L'incrément est atomique en base :
 * deux enregistrements simultanés ne reçoivent jamais le même numéro, et un numéro n'est jamais réutilisé
 * (sauf si la transaction qui l'a pris est annulée).
 */
class NumerotationService
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function prochaine(TypeReference $type, ?\DateTimeImmutable $date = null): string
    {
        $annee = (int) ($date ?? new \DateTimeImmutable())->format('Y');

        $numero = (int) $this->connection->fetchOne(
            'INSERT INTO sequence_numerotation (code, annee, valeur) VALUES (:code, :annee, 1)
             ON CONFLICT (code, annee) DO UPDATE SET valeur = sequence_numerotation.valeur + 1
             RETURNING valeur',
            ['code' => $type->value, 'annee' => $annee],
        );

        return sprintf('PNSM/%s/%d/%0' . $type->largeur() . 'd', $type->value, $annee, $numero);
    }
}
