<?php

namespace App\Service\Ecommerce;

use App\Entity\Ecommerce\Order;
use App\Entity\Ecommerce\OrderItem;
use App\Entity\Ecommerce\Inventory;
use App\Entity\Library\Book;
use App\Entity\User\User;
use Doctrine\ORM\EntityManagerInterface;

class OrderService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private InventoryService $inventoryService
    ) {
    }

    /**
     * Crée une nouvelle commande
     */
    public function createOrder(User $user, array $items, ?string $shippingAddress = null): Order
    {
        $order = new Order();
        $order->setUser($user);
        $order->setShippingAddress($shippingAddress);

        foreach ($items as $item) {
            $this->addItemToOrder($order, $item['book'], $item['quantity']);
        }

        $order->calculateTotalAmount();
        
        $this->entityManager->persist($order);
        $this->entityManager->flush();

        return $order;
    }

    /**
     * Ajoute un item à une commande
     */
    public function addItemToOrder(Order $order, Book $book, int $quantity): OrderItem
    {
        // Vérifier la disponibilité
        if (!$this->inventoryService->checkAvailability($book, $quantity)) {
            throw new \Exception(sprintf('Insufficient stock for book "%s"', $book->getTitle()));
        }

        // Réserver le stock
        $this->inventoryService->reserveStock($book, $quantity);

        // Créer l'item
        $orderItem = new OrderItem();
        $orderItem->setBookOrder($order);
        $orderItem->setBook($book);
        $orderItem->setQuantity($quantity);
        
        // Obtenir le prix depuis l'inventaire
        $inventory = $book->getInventory();
        $orderItem->setUnitPrice($inventory?->getEffectivePrice() ?? '0.00');

        $order->addOrderItem($orderItem);

        return $orderItem;
    }

    /**
     * Confirme une commande (finalise l'achat)
     */
    public function confirmOrder(Order $order): void
    {
        if ($order->getStatus() !== 'pending') {
            throw new \Exception('Only pending orders can be confirmed');
        }

        // Confirmer la vente pour chaque item
        foreach ($order->getOrderItems() as $item) {
            $this->inventoryService->confirmSale($item->getBook(), $item->getQuantity());
        }

        $order->setStatus('confirmed');
        $this->entityManager->flush();
    }

    /**
     * Annule une commande
     */
    public function cancelOrder(Order $order, string $reason = ''): void
    {
        if (!$order->IsCancellable()) {
            throw new \Exception('This order cannot be cancelled');
        }

        // Libérer le stock réservé
        foreach ($order->getOrderItems() as $item) {
            $this->inventoryService->unreserveStock($item->getBook(), $item->getQuantity());
        }

        $order->setStatus('cancelled');
        if ($reason) {
            $order->setNotes($order->getNotes() . "\nCancelled: " . $reason);
        }
        
        $this->entityManager->flush();
    }

    /**
     * Met à jour le statut d'une commande
     */
    public function updateOrderStatus(Order $order, string $newStatus): void
    {
        $validTransitions = [
            'pending' => ['confirmed', 'cancelled'],
            'confirmed' => ['processing', 'cancelled'],
            'processing' => ['shipped', 'cancelled'],
            'shipped' => ['delivered'],
            'delivered' => [], // État final
            'cancelled' => [] // État final
        ];

        $currentStatus = $order->getStatus();
        
        if (!isset($validTransitions[$currentStatus])) {
            throw new \Exception('Invalid current status');
        }

        if (!in_array($newStatus, $validTransitions[$currentStatus])) {
            throw new \Exception(sprintf('Cannot transition from %s to %s', $currentStatus, $newStatus));
        }

        $order->setStatus($newStatus);
        $this->entityManager->flush();
    }

    /**
     * Calcule les statistiques de commandes
     */
    public function getOrderStatistics(): array
    {
        $qb = $this->entityManager->createQueryBuilder();
        
        $stats = $qb->select('o.status', 'COUNT(o.id) as count', 'SUM(o.totalAmount) as revenue')
            ->from(Order::class, 'o')
            ->groupBy('o.status')
            ->getQuery()
            ->getResult();

        $result = [
            'total_orders' => 0,
            'total_revenue' => 0,
            'by_status' => []
        ];

        foreach ($stats as $stat) {
            $result['total_orders'] += $stat['count'];
            $result['total_revenue'] += (float)$stat['revenue'];
            $result['by_status'][$stat['status']] = [
                'count' => $stat['count'],
                'revenue' => (float)$stat['revenue']
            ];
        }

        return $result;
    }

    /**
     * Obtient le chiffre d'affaires sur une période
     */
    public function getRevenueForPeriod(\DateTime $startDate, \DateTime $endDate): float
    {
        $qb = $this->entityManager->createQueryBuilder();
        
        $result = $qb->select('SUM(o.totalAmount) as revenue')
            ->from(Order::class, 'o')
            ->where('o.createdAt BETWEEN :start AND :end')
            ->andWhere('o.status IN (:validStatuses)')
            ->setParameter('start', $startDate)
            ->setParameter('end', $endDate)
            ->setParameter('validStatuses', ['confirmed', 'processing', 'shipped', 'delivered'])
            ->getQuery()
            ->getSingleScalarResult();

        return (float) ($result ?? 0);
    }
}