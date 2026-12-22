<?php

namespace App\Archive\Infrastructure\Persistence;

use App\Archive\Domain\Repository\DossiersAVerserInterface;
use App\Courrier\Domain\Entity\Courrier;
use App\Courrier\Domain\Enum\StatutCourrier;
use App\Rapport\Domain\Entity\Rapport;
use App\Rapport\Domain\Enum\StatutRapport;
use Doctrine\ORM\EntityManagerInterface;

class DossiersAVerser implements DossiersAVerserInterface
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function courriersClotures(): array
    {
        return $this->em->getRepository(Courrier::class)->findBy(['statut' => StatutCourrier::CLOTURE]);
    }

    public function rapportsValides(): array
    {
        return $this->em->getRepository(Rapport::class)->findBy(['statut' => StatutRapport::VALIDE]);
    }
}
