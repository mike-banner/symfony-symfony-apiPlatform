<?php

namespace App\Entity\Ecommerce;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Delete;
use App\Repository\Ecommerce\OrderItemRepository;
use App\Entity\Library\Book;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: OrderItemRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(security: "is_granted('ROLE_ADMIN')"),
        new Get(security: "is_granted('ROLE_ADMIN') or object.getBookOrder().getUser() == user"),
        new Post(security: "is_granted('ROLE_USER')"),
        new Put(security: "is_granted('ROLE_ADMIN') or (object.getBookOrder().getUser() == user and object.getBookOrder().getStatus() == 'pending')"),
        new Delete(security: "is_granted('ROLE_ADMIN') or (object.getBookOrder().getUser() == user and object.getBookOrder().getStatus() == 'pending')")
    ],
    normalizationContext: ['groups' => ['order_item:read']],
    denormalizationContext: ['groups' => ['order_item:write']],
    paginationEnabled: true,
    paginationItemsPerPage: 50
)]
class OrderItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['order_item:read', 'order:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Order::class, inversedBy: 'orderItems')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    #[Groups(['order_item:read', 'order_item:write'])]
    private ?Order $bookOrder = null;

    #[ORM\ManyToOne(targetEntity: Book::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    #[Groups(['order_item:read', 'order_item:write', 'order:read'])]
    private ?Book $book = null;

    #[ORM\Column]
    #[Assert\NotBlank]
    #[Assert\Positive]
    #[Groups(['order_item:read', 'order_item:write', 'order:read'])]
    private ?int $quantity = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 8, scale: 2)]
    #[Assert\NotBlank]
    #[Assert\Positive]
    #[Groups(['order_item:read', 'order_item:write', 'order:read'])]
    private ?string $unitPrice = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Groups(['order_item:read', 'order:read'])]
    private ?string $subtotal = '0.00';

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['order_item:read'])]
    private ?\DateTimeInterface $createdAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTime();
    }

    #[ORM\PrePersist]
    #[ORM\PreUpdate]
    public function calculateSubtotal(): void
    {
        if ($this->quantity && $this->unitPrice) {
            $this->subtotal = (string)($this->quantity * (float)$this->unitPrice);
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getBookOrder(): ?Order
    {
        return $this->bookOrder;
    }

    public function setBookOrder(?Order $bookOrder): static
    {
        $this->bookOrder = $bookOrder;
        return $this;
    }

    public function getBook(): ?Book
    {
        return $this->book;
    }

    public function setBook(?Book $book): static
    {
        $this->book = $book;
        return $this;
    }

    public function getQuantity(): ?int
    {
        return $this->quantity;
    }

    public function setQuantity(int $quantity): static
    {
        $this->quantity = $quantity;
        $this->calculateSubtotal();
        return $this;
    }

    public function getUnitPrice(): ?string
    {
        return $this->unitPrice;
    }

    public function setUnitPrice(string $unitPrice): static
    {
        $this->unitPrice = $unitPrice;
        $this->calculateSubtotal();
        return $this;
    }

    public function getSubtotal(): ?string
    {
        return $this->subtotal;
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    /**
     * Calcule le prix total avec quantité
     */
    #[Groups(['order_item:read', 'order:read'])]
    public function getTotalPrice(): string
    {
        return $this->subtotal;
    }

    public function __toString(): string
    {
        return sprintf('%s x%d', 
            $this->book?->getTitle() ?? 'Unknown', 
            $this->quantity ?? 0
        );
    }
}