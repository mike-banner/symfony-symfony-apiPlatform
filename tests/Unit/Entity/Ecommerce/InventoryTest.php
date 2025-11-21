<?php

namespace App\Tests\Unit\Entity\Ecommerce;

use App\Entity\Ecommerce\Inventory;
use PHPUnit\Framework\TestCase;

class InventoryTest extends TestCase
{
    public function testInventoryStatus(): void
    {
        $inventory = new Inventory();
        $inventory->setQuantity(10);
        $inventory->setReservedQuantity(0);
        $inventory->setMinThreshold(5);

        // Should be in stock
        $this->assertTrue($inventory->isInStock());
        $this->assertFalse($inventory->isLowStock());
        $this->assertEquals('in_stock', $inventory->getStatus());

        // Reserve some items to trigger low stock
        $inventory->setReservedQuantity(6); // Available: 4
        $this->assertTrue($inventory->isLowStock());
        $this->assertEquals('low_stock', $inventory->getStatus());

        // Reserve all items
        $inventory->setReservedQuantity(10); // Available: 0
        $this->assertFalse($inventory->isInStock());
        $this->assertEquals('out_of_stock', $inventory->getStatus());
    }

    public function testInventoryReservation(): void
    {
        $inventory = new Inventory();
        $inventory->setQuantity(10);
        
        // Reserve valid amount
        $success = $inventory->reserve(5);
        $this->assertTrue($success);
        $this->assertEquals(5, $inventory->getReservedQuantity());

        // Try to reserve more than available
        $success = $inventory->reserve(6); // Only 5 left available
        $this->assertFalse($success);
        $this->assertEquals(5, $inventory->getReservedQuantity());
    }
}
