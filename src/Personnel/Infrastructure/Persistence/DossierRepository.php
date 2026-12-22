<?php

namespace App\Personnel\Infrastructure\Persistence;

use App\Organisation\Domain\Entity\Agent;
use App\Personnel\Domain\Entity\DemandeProfil;
use App\Personnel\Domain\Entity\EvenementDossier;
use App\Personnel\Domain\Enum\StatutDemandeProfil;
use App\Personnel\Domain\Repository\DossierRepositoryInterface;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\ORM\EntityManagerInterface;

class DossierRepository implements DossierRepositoryInterface
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function evenements(Agent $agent): array
    {
        return $this->em->getRepository(EvenementDossier::class)->findBy(['agent' => $agent], ['dateEvenement' => 'DESC', 'id' => 'DESC']);
    }

    public function getEvenement(int $id): EvenementDossier
    {
        return $this->em->find(EvenementDossier::class, $id) ?? throw new NotFoundException('Ligne du dossier', $id);
    }

    public function supprimerEvenement(EvenementDossier $evenement): void
    {
        $this->em->remove($evenement);
        $this->em->flush();
    }

    public function getDemande(int $id): DemandeProfil
    {
        return $this->em->find(DemandeProfil::class, $id) ?? throw new NotFoundException('Demande de mise à jour', $id);
    }

    public function demandes(?StatutDemandeProfil $statut, ?Agent $agent): array
    {
        $criteres = array_filter(['statut' => $statut, 'agent' => $agent]);

        return $this->em->getRepository(DemandeProfil::class)->findBy($criteres, ['id' => 'DESC']);
    }

    public function save(EvenementDossier|DemandeProfil $element): void
    {
        $this->em->persist($element);
        $this->em->flush();
    }
}
