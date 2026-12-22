<?php

namespace App\Notification\Infrastructure\Persistence;

use App\Notification\Domain\Entity\Notification;
use App\Notification\Domain\Entity\PreferenceNotification;
use App\Notification\Domain\Enum\ModeNotification;
use App\Notification\Domain\Enum\RubriqueNotification;
use App\Notification\Domain\Repository\NotificationRepositoryInterface;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Notification>
 */
class NotificationRepository extends ServiceEntityRepository implements NotificationRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Notification::class);
    }

    public function getDe(int $id, Utilisateur $destinataire): Notification
    {
        return $this->findOneBy(['id' => $id, 'destinataire' => $destinataire]) ?? throw new NotFoundException('Notification', $id);
    }

    public function search(Utilisateur $destinataire, string $filtre, ?RubriqueNotification $rubrique, int $offset, int $limit): Paginator
    {
        $qb = $this->createQueryBuilder('n')->where('n.destinataire = :u')->setParameter('u', $destinataire)
            ->orderBy('n.id', 'DESC');

        match ($filtre) {
            'non_lues' => $qb->andWhere('n.lueAt IS NULL'),
            'urgentes' => $qb->andWhere('n.urgente = true'),
            default => null,
        };
        if ($rubrique !== null) {
            $qb->andWhere('n.rubrique = :r')->setParameter('r', $rubrique);
        }

        return new Paginator($qb->setFirstResult($offset)->setMaxResults($limit));
    }

    public function compterNonLues(Utilisateur $destinataire): int
    {
        return $this->count(['destinataire' => $destinataire, 'lueAt' => null]);
    }

    public function marquerToutesLues(Utilisateur $destinataire): int
    {
        return (int) $this->createQueryBuilder('n')->update()->set('n.lueAt', ':now')
            ->where('n.destinataire = :u AND n.lueAt IS NULL')
            ->setParameter('now', new \DateTimeImmutable())->setParameter('u', $destinataire)
            ->getQuery()->execute();
    }

    public function findARecapituler(): array
    {
        return $this->getEntityManager()->createQuery(
            'SELECT n FROM ' . Notification::class . ' n, ' . PreferenceNotification::class . ' p
             WHERE p.utilisateur = n.destinataire AND p.mode = :mode AND n.envoyeeAt IS NULL ORDER BY n.id'
        )->setParameter('mode', ModeNotification::RECAPITULATIF)->getResult();
    }

    public function findPreference(Utilisateur $utilisateur): ?PreferenceNotification
    {
        return $this->getEntityManager()->find(PreferenceNotification::class, $utilisateur->getId());
    }

    public function add(object $entite): void
    {
        $this->getEntityManager()->persist($entite);
    }

    public function flush(): void
    {
        $this->getEntityManager()->flush();
    }
}
