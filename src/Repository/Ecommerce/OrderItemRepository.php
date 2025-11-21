<?php

namespace App\Repository\Ecommerce;

use App\Entity\Ecommerce\OrderItem;
use App\Entity\Ecommerce\Order;
use App\Entity\Library\Book;
use App\Entity\User\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<OrderItem>
 */
class OrderItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OrderItem::class);
    }

    /**
     * Sauvegarde un item de commande
     */
    public function save(OrderItem $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Supprime un item de commande
     */
    public function remove(OrderItem $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Trouve tous les items d'une commande
     */
    public function findByOrder(Order $order): array
    {
        return $this->createQueryBuilder('oi')
            ->andWhere('oi.bookOrder = :order')
            ->setParameter('order', $order)
            ->orderBy('oi.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve tous les items d'un livre spécifique
     */
    public function findByBook(Book $book): array
    {
        return $this->createQueryBuilder('oi')
            ->leftJoin('oi.bookOrder', 'o')
            ->andWhere('oi.book = :book')
            ->andWhere('o.status != :cancelled')
            ->setParameter('book', $book)
            ->setParameter('cancelled', 'cancelled')
            ->orderBy('oi.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les items d'un utilisateur spécifique
     */
    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('oi')
            ->leftJoin('oi.bookOrder', 'o')
            ->andWhere('o.user = :user')
            ->setParameter('user', $user)
            ->orderBy('oi.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Calcule le total vendu pour un livre
     */
    public function getTotalSoldByBook(Book $book): int
    {
        $result = $this->createQueryBuilder('oi')
            ->select('SUM(oi.quantity) as totalSold')
            ->leftJoin('oi.bookOrder', 'o')
            ->andWhere('oi.book = :book')
            ->andWhere('o.status IN (:validStatuses)')
            ->setParameter('book', $book)
            ->setParameter('validStatuses', ['confirmed', 'processing', 'shipped', 'delivered'])
            ->getQuery()
            ->getSingleScalarResult();

        return (int) ($result ?? 0);
    }

    /**
     * Obtient les livres les plus vendus
     */
    public function getBestSellingBooks(int $limit = 10): array
    {
        return $this->createQueryBuilder('oi')
            ->select('b.title', 'b.id as bookId', 'SUM(oi.quantity) as totalSold', 'COUNT(DISTINCT o.id) as orderCount')
            ->leftJoin('oi.book', 'b')
            ->leftJoin('oi.bookOrder', 'o')
            ->andWhere('o.status IN (:validStatuses)')
            ->setParameter('validStatuses', ['confirmed', 'processing', 'shipped', 'delivered'])
            ->groupBy('b.id')
            ->orderBy('totalSold', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Calcule le chiffre d'affaires par livre
     */
    public function getRevenueByBook(Book $book): float
    {
        $result = $this->createQueryBuilder('oi')
            ->select('SUM(oi.subtotal) as revenue')
            ->leftJoin('oi.bookOrder', 'o')
            ->andWhere('oi.book = :book')
            ->andWhere('o.status IN (:validStatuses)')
            ->setParameter('book', $book)
            ->setParameter('validStatuses', ['confirmed', 'processing', 'shipped', 'delivered'])
            ->getQuery()
            ->getSingleScalarResult();

        return (float) ($result ?? 0);
    }

    /**
     * Obtient les items avec les plus gros chiffres d'affaires
     */
    public function getTopRevenueItems(int $limit = 10): array
    {
        return $this->createQueryBuilder('oi')
            ->select('b.title', 'b.id as bookId', 'SUM(oi.subtotal) as totalRevenue', 'SUM(oi.quantity) as totalQuantity')
            ->leftJoin('oi.book', 'b')
            ->leftJoin('oi.bookOrder', 'o')
            ->andWhere('o.status IN (:validStatuses)')
            ->setParameter('validStatuses', ['confirmed', 'processing', 'shipped', 'delivered'])
            ->groupBy('b.id')
            ->orderBy('totalRevenue', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les items par période
     */
    public function findInPeriod(\DateTime $startDate, \DateTime $endDate): array
    {
        return $this->createQueryBuilder('oi')
            ->leftJoin('oi.bookOrder', 'o')
            ->andWhere('oi.createdAt BETWEEN :start AND :end')
            ->setParameter('start', $startDate)
            ->setParameter('end', $endDate)
            ->orderBy('oi.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Calcule la quantité moyenne par commande
     */
    public function getAverageQuantityPerOrder(): float
    {
        $result = $this->createQueryBuilder('oi')
            ->select('AVG(oi.quantity) as avgQuantity')
            ->leftJoin('oi.bookOrder', 'o')
            ->andWhere('o.status != :cancelled')
            ->setParameter('cancelled', 'cancelled')
            ->getQuery()
            ->getSingleScalarResult();

        return (float) ($result ?? 0);
    }

    /**
     * Trouve les items avec les plus grosses quantités
     */
    public function findLargestQuantities(int $limit = 20): array
    {
        return $this->createQueryBuilder('oi')
            ->leftJoin('oi.book', 'b')
            ->leftJoin('oi.bookOrder', 'o')
            ->addSelect('b', 'o')
            ->andWhere('o.status != :cancelled')
            ->setParameter('cancelled', 'cancelled')
            ->orderBy('oi.quantity', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Obtient les statistiques des ventes par catégorie
     */
    public function getSalesByCategory(): array
    {
        return $this->createQueryBuilder('oi')
            ->select('c.name as categoryName', 'SUM(oi.quantity) as totalSold', 'SUM(oi.subtotal) as totalRevenue')
            ->leftJoin('oi.book', 'b')
            ->leftJoin('b.category', 'c')
            ->leftJoin('oi.bookOrder', 'o')
            ->andWhere('o.status IN (:validStatuses)')
            ->setParameter('validStatuses', ['confirmed', 'processing', 'shipped', 'delivered'])
            ->groupBy('c.id')
            ->orderBy('totalRevenue', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Obtient les statistiques des ventes par auteur
     */
    public function getSalesByAuthor(): array
    {
        return $this->createQueryBuilder('oi')
            ->select('a.name as authorName', 'SUM(oi.quantity) as totalSold', 'SUM(oi.subtotal) as totalRevenue')
            ->leftJoin('oi.book', 'b')
            ->leftJoin('b.authors', 'a')
            ->leftJoin('oi.bookOrder', 'o')
            ->andWhere('o.status IN (:validStatuses)')
            ->setParameter('validStatuses', ['confirmed', 'processing', 'shipped', 'delivered'])
            ->groupBy('a.id')
            ->orderBy('totalRevenue', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les livres achetés ensemble (recommandations)
     */
    public function findFrequentlyBoughtTogether(Book $book, int $limit = 5): array
    {
        return $this->createQueryBuilder('oi1')
            ->select('b2.title', 'b2.id as bookId', 'COUNT(DISTINCT o.id) as frequency')
            ->leftJoin('oi1.bookOrder', 'o')
            ->leftJoin('o.orderItems', 'oi2')
            ->leftJoin('oi2.book', 'b2')
            ->andWhere('oi1.book = :book')
            ->andWhere('b2.id != :bookId')
            ->andWhere('o.status IN (:validStatuses)')
            ->setParameter('book', $book)
            ->setParameter('bookId', $book->getId())
            ->setParameter('validStatuses', ['confirmed', 'processing', 'shipped', 'delivered'])
            ->groupBy('b2.id')
            ->orderBy('frequency', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Calcule les ventes mensuelles
     */
    public function getMonthlySales(int $year): array
    {
        $results = $this->createQueryBuilder('oi')
            ->select('MONTH(oi.createdAt) as month', 'SUM(oi.quantity) as totalQuantity', 'SUM(oi.subtotal) as totalRevenue')
            ->leftJoin('oi.bookOrder', 'o')
            ->andWhere('YEAR(oi.createdAt) = :year')
            ->andWhere('o.status IN (:validStatuses)')
            ->setParameter('year', $year)
            ->setParameter('validStatuses', ['confirmed', 'processing', 'shipped', 'delivered'])
            ->groupBy('month')
            ->orderBy('month', 'ASC')
            ->getQuery()
            ->getResult();

        // Initialiser tous les mois
        $monthlySales = [];
        for ($i = 1; $i <= 12; $i++) {
            $monthlySales[$i] = [
                'month' => $i,
                'totalQuantity' => 0,
                'totalRevenue' => 0.0
            ];
        }

        foreach ($results as $result) {
            $month = (int)$result['month'];
            $monthlySales[$month] = [
                'month' => $month,
                'totalQuantity' => (int)$result['totalQuantity'],
                'totalRevenue' => (float)$result['totalRevenue']
            ];
        }

        return array_values($monthlySales);
    }

    /**
     * Obtient le prix moyen par livre
     */
    public function getAverageBookPrice(): float
    {
        $result = $this->createQueryBuilder('oi')
            ->select('AVG(oi.unitPrice) as avgPrice')
            ->leftJoin('oi.bookOrder', 'o')
            ->andWhere('o.status != :cancelled')
            ->setParameter('cancelled', 'cancelled')
            ->getQuery()
            ->getSingleScalarResult();

        return (float) ($result ?? 0);
    }

    /**
     * Trouve les items les plus récents
     */
    public function findRecent(int $limit = 20): array
    {
        return $this->createQueryBuilder('oi')
            ->leftJoin('oi.book', 'b')
            ->leftJoin('oi.bookOrder', 'o')
            ->leftJoin('o.user', 'u')
            ->addSelect('b', 'o', 'u')
            ->orderBy('oi.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Calcule les statistiques complètes
     */
    public function getCompleteStats(): array
    {
        $totalItems = $this->createQueryBuilder('oi')
            ->select('COUNT(oi.id)')
            ->getQuery()
            ->getSingleScalarResult();

        $totalQuantity = $this->createQueryBuilder('oi')
            ->select('SUM(oi.quantity)')
            ->leftJoin('oi.bookOrder', 'o')
            ->andWhere('o.status != :cancelled')
            ->setParameter('cancelled', 'cancelled')
            ->getQuery()
            ->getSingleScalarResult();

        $totalRevenue = $this->createQueryBuilder('oi')
            ->select('SUM(oi.subtotal)')
            ->leftJoin('oi.bookOrder', 'o')
            ->andWhere('o.status != :cancelled')
            ->setParameter('cancelled', 'cancelled')
            ->getQuery()
            ->getSingleScalarResult();

        return [
            'total_items' => (int)$totalItems,
            'total_quantity_sold' => (int)($totalQuantity ?? 0),
            'total_revenue' => (float)($totalRevenue ?? 0),
            'average_quantity_per_order' => $this->getAverageQuantityPerOrder(),
            'average_book_price' => $this->getAverageBookPrice(),
        ];
    }

    //    /**
    //     * @return OrderItem[] Returns an array of OrderItem objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('o')
    //            ->andWhere('o.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('o.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?OrderItem
    //    {
    //        return $this->createQueryBuilder('o')
    //            ->andWhere('o.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}