<?php

namespace App\Tests\Unit\Entity\Ecommerce;

use App\Entity\Ecommerce\Order;
use App\Entity\Ecommerce\OrderItem;
use App\Entity\User\User;
use PHPUnit\Framework\TestCase;

class OrderTest extends TestCase
{
    public function testOrderCreate(): void
    {
        $order = new Order();
        $this->assertNotNull($order->getOrderNumber());
        $this->assertEquals('pending', $order->getStatus());
        $this->assertEquals('0.00', $order->getTotalAmount());
    }

    public function testOrderTotalCalculation(): void
    {
        $order = new Order();
        
        $item1 = new OrderItem();
        $item1->setQuantity(2);
        $item1->setUnitPrice('10.00'); // 20.00
        
        $item2 = new OrderItem();
        $item2->setQuantity(1);
        $item2->setUnitPrice('5.50'); // 5.50

        $order->addOrderItem($item1);
        $order->addOrderItem($item2);

        $this->assertEquals('25.5', $order->getTotalAmount());
        $this->assertEquals(3, $order->getTotalItems());
    }

    public function testOrderUserRelationship(): void
    {
        $order = new Order();
        $user = new User();
        $user->setEmail('test@test.com');

        $order->setUser($user);
        $this->assertEquals($user, $order->getUser());
    }
}
