<?php

namespace App\Repository\Ecommerce;

use App\Entity\Ecommerce\Order;
use App\Entity\User\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Order>
 */
class OrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Order::class);
    }

    /**
     * Sauvegarde une commande
     */
    public function save(Order $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Supprime une commande
     */
    public function remove(Order $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Trouve les commandes d'un utilisateur
     */
    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.user = :user')
            ->setParameter('user', $user)
            ->orderBy('o.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les commandes par statut
     */
    public function findByStatus(string $status): array
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.status = :status')
            ->setParameter('status', $status)
            ->orderBy('o.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les commandes récentes
     */
    public function findRecent(int $limit = 10): array
    {
        return $this->createQueryBuilder('o')
            ->orderBy('o.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Calcule le chiffre d'affaires sur une période
     */
    public function getRevenueByDateRange(\DateTime $startDate, \DateTime $endDate): float
    {
        $result = $this->createQueryBuilder('o')
            ->select('SUM(o.totalAmount) as revenue')
            ->andWhere('o.createdAt BETWEEN :start AND :end')
            ->andWhere('o.status IN (:validStatuses)')
            ->setParameter('start', $startDate)
            ->setParameter('end', $endDate)
            ->setParameter('validStatuses', ['confirmed', 'processing', 'shipped', 'delivered'])
            ->getQuery()
            ->getSingleScalarResult();

        return (float) ($result ?? 0);
    }

    /**
     * Obtient les statistiques des commandes
     */
    public function getOrderStats(): array
    {
        return $this->createQueryBuilder('o')
            ->select('o.status', 'COUNT(o.id) as count', 'SUM(o.totalAmount) as totalAmount')
            ->groupBy('o.status')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les meilleures commandes (plus gros montants)
     */
    public function findTopOrders(int $limit = 10): array
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.status != :cancelled')
            ->setParameter('cancelled', 'cancelled')
            ->orderBy('o.totalAmount', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les commandes en attente de traitement
     */
    public function findPendingOrders(): array
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.status IN (:statuses)')
            ->setParameter('statuses', ['pending', 'confirmed'])
            ->orderBy('o.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Calcule le panier moyen
     */
    public function getAverageOrderAmount(): float
    {
        $result = $this->createQueryBuilder('o')
            ->select('AVG(o.totalAmount) as avgAmount')
            ->andWhere('o.status != :cancelled')
            ->setParameter('cancelled', 'cancelled')
            ->getQuery()
            ->getSingleScalarResult();

        return (float) ($result ?? 0);
    }

    /**
     * Trouve les commandes par numéro de commande
     */
    public function findByOrderNumber(string $orderNumber): ?Order
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.orderNumber = :orderNumber')
            ->setParameter('orderNumber', $orderNumber)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Trouve les commandes par plage de montant
     */
    public function findByAmountRange(float $minAmount, float $maxAmount): array
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.totalAmount BETWEEN :min AND :max')
            ->setParameter('min', $minAmount)
            ->setParameter('max', $maxAmount)
            ->orderBy('o.totalAmount', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Compte les commandes par statut
     */
    public function countByStatus(): array
    {
        $results = $this->createQueryBuilder('o')
            ->select('o.status', 'COUNT(o.id) as count')
            ->groupBy('o.status')
            ->getQuery()
            ->getResult();

        $counts = [];
        foreach ($results as $result) {
            $counts[$result['status']] = (int)$result['count'];
        }

        return $counts;
    }

    /**
     * Trouve les commandes expédiées sans date de livraison
     */
    public function findShippedWithoutDelivery(): array
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.status = :shipped')
            ->andWhere('o.deliveredAt IS NULL')
            ->setParameter('shipped', 'shipped')
            ->orderBy('o.shippedAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Calcule le temps moyen de traitement des commandes
     */
    public function getAverageProcessingTime(): ?int
    {
        $result = $this->createQueryBuilder('o')
            ->select('AVG(TIMESTAMPDIFF(HOUR, o.createdAt, o.shippedAt)) as avgHours')
            ->andWhere('o.status IN (:statuses)')
            ->andWhere('o.shippedAt IS NOT NULL')
            ->setParameter('statuses', ['shipped', 'delivered'])
            ->getQuery()
            ->getSingleScalarResult();

        return $result ? (int)$result : null;
    }

    /**
     * Trouve les commandes d'un utilisateur par statut
     */
    public function findByUserAndStatus(User $user, string $status): array
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.user = :user')
            ->andWhere('o.status = :status')
            ->setParameter('user', $user)
            ->setParameter('status', $status)
            ->orderBy('o.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Obtient les commandes avec leurs items (optimisé)
     */
    public function findWithItems(int $limit = 20): array
    {
        return $this->createQueryBuilder('o')
            ->leftJoin('o.orderItems', 'oi')
            ->leftJoin('oi.book', 'b')
            ->addSelect('oi', 'b')
            ->orderBy('o.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Calcule le chiffre d'affaires mensuel
     */
    public function getMonthlyRevenue(int $year): array
    {
        $results = $this->createQueryBuilder('o')
            ->select('MONTH(o.createdAt) as month', 'SUM(o.totalAmount) as revenue')
            ->andWhere('YEAR(o.createdAt) = :year')
            ->andWhere('o.status IN (:validStatuses)')
            ->setParameter('year', $year)
            ->setParameter('validStatuses', ['confirmed', 'processing', 'shipped', 'delivered'])
            ->groupBy('month')
            ->orderBy('month', 'ASC')
            ->getQuery()
            ->getResult();

        // Initialiser tous les mois avec 0
        $monthlyRevenue = array_fill(1, 12, 0);
        
        foreach ($results as $result) {
            $monthlyRevenue[(int)$result['month']] = (float)$result['revenue'];
        }

        return $monthlyRevenue;
    }

    /**
     * Trouve les commandes nécessitant une attention (anciennes pending)
     */
    public function findRequiringAttention(int $daysOld = 3): array
    {
        $date = new \DateTime("-{$daysOld} days");
        
        return $this->createQueryBuilder('o')
            ->andWhere('o.status = :pending')
            ->andWhere('o.createdAt < :date')
            ->setParameter('pending', 'pending')
            ->setParameter('date', $date)
            ->orderBy('o.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Obtient le top des clients par montant de commandes
     */
    public function getTopCustomers(int $limit = 10): array
    {
        return $this->createQueryBuilder('o')
            ->select('u.username', 'u.email', 'COUNT(o.id) as orderCount', 'SUM(o.totalAmount) as totalSpent')
            ->leftJoin('o.user', 'u')
            ->andWhere('o.status != :cancelled')
            ->setParameter('cancelled', 'cancelled')
            ->groupBy('u.id')
            ->orderBy('totalSpent', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les commandes par date de création
     */
    public function findByCreatedAt(\DateTime $date): array
    {
        return $this->createQueryBuilder('o')
            ->andWhere('DATE(o.createdAt) = DATE(:date)')
            ->setParameter('date', $date)
            ->orderBy('o.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Obtient les commandes d'aujourd'hui
     */
    public function findTodayOrders(): array
    {
        return $this->findByCreatedAt(new \DateTime());
    }

    /**
     * Calcule le nombre total de commandes
     */
    public function getTotalOrdersCount(): int
    {
        return (int) $this->createQueryBuilder('o')
            ->select('COUNT(o.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Obtient les dernières commandes confirmées
     */
    public function findRecentConfirmed(int $limit = 5): array
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.status = :status')
            ->setParameter('status', 'confirmed')
            ->orderBy('o.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les commandes d'une période spécifique
     */
    public function findInPeriod(\DateTime $startDate, \DateTime $endDate): array
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.createdAt BETWEEN :start AND :end')
            ->setParameter('start', $startDate)
            ->setParameter('end', $endDate)
            ->orderBy('o.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Calcule les statistiques complètes
     */
    public function getCompleteStats(): array
    {
        $totalOrders = $this->getTotalOrdersCount();
        $statusCounts = $this->countByStatus();
        $averageAmount = $this->getAverageOrderAmount();
        $todayOrders = count($this->findTodayOrders());
        
        return [
            'total_orders' => $totalOrders,
            'today_orders' => $todayOrders,
            'average_amount' => $averageAmount,
            'status_breakdown' => $statusCounts,
            'pending_orders' => $statusCounts['pending'] ?? 0,
            'completed_orders' => $statusCounts['delivered'] ?? 0,
        ];
    }

    //    /**
    //     * @return Order[] Returns an array of Order objects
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

    //    public function findOneBySomeField($value): ?Order
    //    {
    //        return $this->createQueryBuilder('o')
    //            ->andWhere('o.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}