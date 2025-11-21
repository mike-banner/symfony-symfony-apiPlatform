<?php

namespace App\Service\Ecommerce;

use App\Entity\Ecommerce\Inventory;
use App\Entity\Library\Book;
use App\Repository\Ecommerce\InventoryRepository;
use Doctrine\ORM\EntityManagerInterface;

class InventoryService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private InventoryRepository $inventoryRepository
    ) {
    }

    /**
     * Vérifie la disponibilité d'un livre
     */
    public function checkAvailability(Book $book, int $quantity): bool
    {
        $inventory = $this->inventoryRepository->findByBook($book);
        
        if (!$inventory) {
            return false;
        }

        return $inventory->getAvailableQuantity() >= $quantity;
    }

    /**
     * Réserve du stock pour une commande
     */
    public function reserveStock(Book $book, int $quantity): bool
    {
        $inventory = $this->inventoryRepository->findByBook($book);
        
        if (!$inventory) {
            throw new \Exception(sprintf('No inventory found for book "%s"', $book->getTitle()));
        }

        if (!$inventory->reserve($quantity)) {
            throw new \Exception(sprintf('Insufficient stock for book "%s". Available: %d, Requested: %d', 
                $book->getTitle(), 
                $inventory->getAvailableQuantity(), 
                $quantity
            ));
        }

        $this->entityManager->flush();
        return true;
    }

    /**
     * Libère du stock réservé
     */
    public function unreserveStock(Book $book, int $quantity): void
    {
        $inventory = $this->inventoryRepository->findByBook($book);
        
        if (!$inventory) {
            return; // Pas d'inventaire, rien à faire
        }

        $inventory->unreserve($quantity);
        $this->entityManager->flush();
    }

    /**
     * Confirme une vente (retire définitivement du stock)
     */
    public function confirmSale(Book $book, int $quantity): bool
    {
        $inventory = $this->inventoryRepository->findByBook($book);
        
        if (!$inventory) {
            throw new \Exception(sprintf('No inventory found for book "%s"', $book->getTitle()));
        }

        if (!$inventory->confirmSale($quantity)) {
            throw new \Exception(sprintf('Cannot confirm sale for book "%s"', $book->getTitle()));
        }

        $this->entityManager->flush();
        return true;
    }

    /**
     * Ajoute du stock
     */
    public function addStock(Book $book, int $quantity): void
    {
        $inventory = $this->inventoryRepository->findByBook($book);
        
        if (!$inventory) {
            throw new \Exception(sprintf('No inventory found for book "%s"', $book->getTitle()));
        }

        $inventory->setQuantity($inventory->getQuantity() + $quantity);
        $this->entityManager->flush();
    }

    /**
     * Crée ou met à jour l'inventaire d'un livre
     */
    public function createOrUpdateInventory(Book $book, int $quantity, string $price, ?string $salePrice = null): Inventory
    {
        $inventory = $this->inventoryRepository->findByBook($book);
        
        if (!$inventory) {
            $inventory = new Inventory();
            $inventory->setBook($book);
            $this->entityManager->persist($inventory);
        }

        $inventory->setQuantity($quantity);
        $inventory->setPrice($price);
        $inventory->setSalePrice($salePrice);

        $this->entityManager->flush();
        return $inventory;
    }

    /**
     * Obtient les livres en rupture de stock
     */
    public function getOutOfStockBooks(): array
    {
        return $this->inventoryRepository->findOutOfStock();
    }

    /**
     * Obtient les livres avec stock faible
     */
    public function getLowStockBooks(): array
    {
        return $this->inventoryRepository->findLowStock();
    }

    /**
     * Obtient les statistiques d'inventaire
     */
    public function getInventoryStats(): array
    {
        $stats = $this->inventoryRepository->getStockStats();
        
        $result = [
            'total_products' => 0,
            'total_quantity' => 0,
            'by_status' => []
        ];

        foreach ($stats as $stat) {
            $result['total_products'] += $stat['count'];
            $result['total_quantity'] += $stat['totalQuantity'];
            $result['by_status'][$stat['status']] = [
                'count' => $stat['count'],
                'quantity' => $stat['totalQuantity']
            ];
        }

        return $result;
    }

    /**
     * Met à jour les prix en masse
     */
    public function updatePrices(array $priceUpdates): int
    {
        $updated = 0;
        
        foreach ($priceUpdates as $bookId => $newPrice) {
            $book = $this->entityManager->getRepository(Book::class)->find($bookId);
            if (!$book) {
                continue;
            }

            $inventory = $this->inventoryRepository->findByBook($book);
            if (!$inventory) {
                continue;
            }

            $inventory->setPrice($newPrice);
            $updated++;
        }

        $this->entityManager->flush();
        return $updated;
    }

    /**
     * Vérifie les seuils de stock et retourne les alertes
     */
    public function checkStockAlerts(): array
    {
        $alerts = [];
        
        // Stock faible
        $lowStock = $this->getLowStockBooks();
        foreach ($lowStock as $inventory) {
            $alerts[] = [
                'type' => 'low_stock',
                'book' => $inventory->getBook()->getTitle(),
                'current_stock' => $inventory->getAvailableQuantity(),
                'threshold' => $inventory->getMinThreshold()
            ];
        }

        // Rupture de stock
        $outOfStock = $this->getOutOfStockBooks();
        foreach ($outOfStock as $inventory) {
            $alerts[] = [
                'type' => 'out_of_stock',
                'book' => $inventory->getBook()->getTitle(),
                'current_stock' => 0
            ];
        }

        return $alerts;
    }
}