<?php
// src/Repository/Library/CategoryRepository.php

namespace App\Repository\Library;

use App\Entity\Library\Category;
use App\Entity\Library\Review;
use App\Entity\Library\Book;
use App\Entity\User\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Category>
 */
class CategoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Category::class);
    }

    public function save(Review $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Review $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Trouve les avis pour un livre spécifique
     */
    public function findByBook(Book $book): array
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.book = :book')
            ->setParameter('book', $book)
            ->orderBy('r.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les avis d'un utilisateur
     */
    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.user = :user')
            ->setParameter('user', $user)
            ->orderBy('r.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Calcule la note moyenne d'un livre
     */
    public function getAverageRatingForBook(Book $book): ?float
    {
        $result = $this->createQueryBuilder('r')
            ->select('AVG(r.rating) as avgRating')
            ->andWhere('r.book = :book')
            ->setParameter('book', $book)
            ->getQuery()
            ->getSingleScalarResult();

        return $result ? round((float)$result, 1) : null;
    }

    /**
     * Trouve les meilleurs avis (note >= 4)
     */
    public function findBestReviews(int $limit = 10): array
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.rating >= 4')
            ->andWhere('r.comment IS NOT NULL')
            ->orderBy('r.rating', 'DESC')
            ->addOrderBy('r.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les avis récents
     */
    public function findRecent(int $limit = 5): array
    {
        return $this->createQueryBuilder('r')
            ->leftJoin('r.book', 'b')
            ->leftJoin('r.user', 'u')
            ->addSelect('b', 'u')
            ->orderBy('r.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Obtient les statistiques des avis
     */
    public function getReviewStats(): array
    {
        $totalReviews = $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->getQuery()
            ->getSingleScalarResult();

        $avgRating = $this->createQueryBuilder('r')
            ->select('AVG(r.rating)')
            ->getQuery()
            ->getSingleScalarResult();

        $ratingDistribution = $this->createQueryBuilder('r')
            ->select('r.rating', 'COUNT(r.id) as count')
            ->groupBy('r.rating')
            ->orderBy('r.rating', 'ASC')
            ->getQuery()
            ->getResult();

        return [
            'total_reviews' => (int)$totalReviews,
            'average_rating' => $avgRating ? round((float)$avgRating, 1) : 0,
            'rating_distribution' => $ratingDistribution,
        ];
    }
}

