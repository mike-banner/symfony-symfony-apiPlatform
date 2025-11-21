<?php

namespace App\Entity\Ecommerce;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Doctrine\Orm\Filter\RangeFilter;
use ApiPlatform\Doctrine\Orm\Filter\OrderFilter;
use App\Repository\Ecommerce\InventoryRepository;
use App\Entity\Library\Book;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: InventoryRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(security: "is_granted('ROLE_USER')"),
        new Get(security: "is_granted('ROLE_USER')"),
        new Post(security: "is_granted('ROLE_ADMIN')"),
        new Put(security: "is_granted('ROLE_ADMIN')"),
        new Delete(security: "is_granted('ROLE_ADMIN')")
    ],
    normalizationContext: ['groups' => ['inventory:read']],
    denormalizationContext: ['groups' => ['inventory:write']],
    paginationEnabled: true,
    paginationItemsPerPage: 50
)]
#[ApiFilter(SearchFilter::class, properties: [
    'book.title' => 'ipartial',
    'status' => 'exact'
])]
#[ApiFilter(RangeFilter::class, properties: ['quantity', 'reservedQuantity', 'price'])]
#[ApiFilter(OrderFilter::class, properties: ['quantity', 'price', 'updatedAt'])]
class Inventory
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['inventory:read'])]
    private ?int $id = null;

    #[ORM\OneToOne(targetEntity: Book::class, inversedBy: 'inventory')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    #[Groups(['inventory:read', 'inventory:write'])]
    private ?Book $book = null;

    #[ORM\Column]
    #[Assert\NotBlank]
    #[Assert\GreaterThanOrEqual(0)]
    #[Groups(['inventory:read', 'inventory:write', 'book:read'])]
    private ?int $quantity = 0;

    #[ORM\Column]
    #[Assert\GreaterThanOrEqual(0)]
    #[Groups(['inventory:read', 'inventory:write'])]
    private ?int $reservedQuantity = 0;

    #[ORM\Column]
    #[Assert\GreaterThanOrEqual(0)]
    #[Groups(['inventory:read', 'inventory:write'])]
    private ?int $minThreshold = 5;

    #[ORM\Column(type: Types::DECIMAL, precision: 8, scale: 2)]
    #[Assert\NotBlank]
    #[Assert\Positive]
    #[Groups(['inventory:read', 'inventory:write', 'book:read'])]
    private ?string $price = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 8, scale: 2, nullable: true)]
    #[Assert\Positive]
    #[Groups(['inventory:read', 'inventory:write'])]
    private ?string $salePrice = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: ['in_stock', 'low_stock', 'out_of_stock', 'discontinued'])]
    #[Groups(['inventory:read', 'inventory:write'])]
    private ?string $status = 'in_stock';

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['inventory:read'])]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['inventory:read'])]
    private ?\DateTimeInterface $updatedAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTime();
        $this->updatedAt = new \DateTime();
        $this->updateStatus();
    }

    #[ORM\PreUpdate]
    public function setUpdatedAtValue(): void
    {
        $this->updatedAt = new \DateTime();
        $this->updateStatus();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getBook(): ?Book
    {
        return $this->book;
    }

    public function setBook(Book $book): static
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
        $this->updateStatus();
        return $this;
    }

    public function getReservedQuantity(): ?int
    {
        return $this->reservedQuantity;
    }

    public function setReservedQuantity(int $reservedQuantity): static
    {
        $this->reservedQuantity = $reservedQuantity;
        $this->updateStatus();
        return $this;
    }

    public function getMinThreshold(): ?int
    {
        return $this->minThreshold;
    }

    public function setMinThreshold(int $minThreshold): static
    {
        $this->minThreshold = $minThreshold;
        $this->updateStatus();
        return $this;
    }

    public function getPrice(): ?string
    {
        return $this->price;
    }

    public function setPrice(string $price): static
    {
        $this->price = $price;
        return $this;
    }

    public function getSalePrice(): ?string
    {
        return $this->salePrice;
    }

    public function setSalePrice(?string $salePrice): static
    {
        $this->salePrice = $salePrice;
        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAt;
    }

    /**
     * Calcule la quantité disponible (quantity - reservedQuantity)
     */
    #[Groups(['inventory:read'])]
    public function getAvailableQuantity(): int
    {
        return max(0, $this->quantity - $this->reservedQuantity);
    }

    /**
     * Vérifie si le produit est en stock
     */
    #[Groups(['inventory:read'])]
    public function isInStock(): bool
    {
        return $this->getAvailableQuantity() > 0;
    }

    /**
     * Vérifie si le stock est faible
     */
    #[Groups(['inventory:read'])]
    public function isLowStock(): bool
    {
        return $this->getAvailableQuantity() <= $this->minThreshold && $this->getAvailableQuantity() > 0;
    }

    /**
     * Réserve une quantité pour une commande
     */
    public function reserve(int $quantity): bool
    {
        if ($this->getAvailableQuantity() >= $quantity) {
            $this->reservedQuantity += $quantity;
            $this->updateStatus();
            return true;
        }
        return false;
    }

    /**
     * Libère une quantité réservée
     */
    public function unreserve(int $quantity): void
    {
        $this->reservedQuantity = max(0, $this->reservedQuantity - $quantity);
        $this->updateStatus();
    }

    /**
     * Confirme une vente (retire du stock)
     */
    public function confirmSale(int $quantity): bool
    {
        if ($this->reservedQuantity >= $quantity) {
            $this->quantity -= $quantity;
            $this->reservedQuantity -= $quantity;
            $this->updateStatus();
            return true;
        }
        return false;
    }

    /**
     * Met à jour automatiquement le statut basé sur la quantité
     */
    private function updateStatus(): void
    {
        if ($this->status === 'discontinued') {
            return; // Ne change pas le statut si discontinué
        }

        $available = $this->getAvailableQuantity();
        
        if ($available <= 0) {
            $this->status = 'out_of_stock';
        } elseif ($available <= $this->minThreshold) {
            $this->status = 'low_stock';
        } else {
            $this->status = 'in_stock';
        }
    }

    /**
     * Obtient le prix effectif (prix de vente si disponible, sinon prix normal)
     */
    #[Groups(['inventory:read'])]
    public function getEffectivePrice(): string
    {
        return $this->salePrice ?? $this->price;
    }

    public function __toString(): string
    {
        return sprintf('%s - %d units', 
            $this->book?->getTitle() ?? 'Unknown', 
            $this->quantity
        );
    }
}