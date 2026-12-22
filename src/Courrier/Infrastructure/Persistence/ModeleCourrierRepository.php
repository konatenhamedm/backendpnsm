<?php

namespace App\Courrier\Infrastructure\Persistence;

use App\Courrier\Domain\Entity\ModeleCourrier;
use App\Courrier\Domain\Repository\ModeleCourrierRepositoryInterface;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ModeleCourrier>
 */
class ModeleCourrierRepository extends ServiceEntityRepository implements ModeleCourrierRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ModeleCourrier::class);
    }

    public function getById(int $id): ModeleCourrier
    {
        return $this->find($id) ?? throw new NotFoundException('Modèle de courrier', $id);
    }

    public function visiblesPour(Utilisateur $acteur, ?string $usage): array
    {
        $qb = $this->createQueryBuilder('m')->andWhere('m.auteur = :moi OR m.partage = true')->setParameter('moi', $acteur)->orderBy('m.nom', 'ASC');
        if ($usage !== null) {
            $qb->andWhere('m.usage = :u')->setParameter('u', $usage);
        }

        return $qb->getQuery()->getResult();
    }

    public function save(ModeleCourrier $modele): void
    {
        $this->getEntityManager()->persist($modele);
        $this->getEntityManager()->flush();
    }

    public function remove(ModeleCourrier $modele): void
    {
        $this->getEntityManager()->remove($modele);
        $this->getEntityManager()->flush();
    }
}
