<?php
// src/Repository/Library/PublisherRepository.php

namespace App\Repository\Library;

use App\Entity\Library\Publisher;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Publisher>
 */
class PublisherRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Publisher::class);
    }

    public function save(Publisher $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Publisher $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Trouve les éditeurs par pays
     */
    public function findByCountry(string $country): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.country = :country')
            ->setParameter('country', $country)
            ->orderBy('p.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les éditeurs avec leurs livres
     */
    public function findWithBooks(): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.books', 'b')
            ->addSelect('b')
            ->orderBy('p.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les éditeurs les plus actifs
     */
    public function findMostActive(int $limit = 10): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.books', 'b')
            ->addSelect('COUNT(b.id) as bookCount')
            ->groupBy('p.id')
            ->having('COUNT(b.id) > 0')
            ->orderBy('bookCount', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
