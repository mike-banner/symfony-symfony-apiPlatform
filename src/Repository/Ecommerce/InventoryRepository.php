<?php

namespace App\Repository\Ecommerce;

use App\Entity\Ecommerce\Inventory;
use App\Entity\Library\Book;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Inventory>
 */
class InventoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Inventory::class);
    }

    /**
     * Trouve les produits en rupture de stock
     */
    public function findOutOfStock(): array
    {
        return $this->createQueryBuilder('i')
            ->andWhere('i.status = :status')
            ->setParameter('status', 'out_of_stock')
            ->orderBy('i.updatedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les produits avec stock faible
     */
    public function findLowStock(): array
    {
        return $this->createQueryBuilder('i')
            ->andWhere('i.status = :status')
            ->setParameter('status', 'low_stock')
            ->orderBy('i.quantity', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve l'inventaire par livre
     */
    public function findByBook(Book $book): ?Inventory
    {
        return $this->createQueryBuilder('i')
            ->andWhere('i.book = :book')
            ->setParameter('book', $book)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Obtient les statistiques de stock
     */
    public function getStockStats(): array
    {
        return $this->createQueryBuilder('i')
            ->select('i.status', 'COUNT(i.id) as count', 'SUM(i.quantity) as totalQuantity')
            ->groupBy('i.status')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les produits avec les plus grandes ventes potentielles
     */
    public function findBestSellers(int $limit = 10): array
    {
        return $this->createQueryBuilder('i')
            ->leftJoin('i.book', 'b')
            ->leftJoin('b.reviews', 'r')
            ->addSelect('b', 'AVG(r.rating) as avgRating')
            ->andWhere('i.quantity > 0')
            ->groupBy('i.id')
            ->orderBy('avgRating', 'DESC')
            ->addOrderBy('i.quantity', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}