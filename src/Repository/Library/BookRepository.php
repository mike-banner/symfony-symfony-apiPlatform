<?php

namespace App\Repository\Library;

use App\Entity\Library\Book;
use App\Entity\Library\Author;
use App\Entity\Library\Category;
use App\Entity\Library\Publisher;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Book>
 */
class BookRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Book::class);
    }

    /**
     * Sauvegarde un livre
     */
    public function save(Book $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Supprime un livre
     */
    public function remove(Book $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Recherche de livres par terme (titre, auteur, ISBN)
     */
    public function search(string $term): array
    {
        return $this->createQueryBuilder('b')
            ->leftJoin('b.authors', 'a')
            ->leftJoin('b.category', 'c')
            ->leftJoin('b.publisher', 'p')
            ->andWhere('b.title LIKE :term OR a.name LIKE :term OR b.isbn LIKE :term OR c.name LIKE :term OR p.name LIKE :term')
            ->setParameter('term', '%' . $term . '%')
            ->orderBy('b.title', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les livres par catégorie
     */
    public function findByCategory(Category $category): array
    {
        return $this->createQueryBuilder('b')
            ->andWhere('b.category = :category')
            ->setParameter('category', $category)
            ->orderBy('b.title', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les livres par auteur
     */
    public function findByAuthor(Author $author): array
    {
        return $this->createQueryBuilder('b')
            ->leftJoin('b.authors', 'a')
            ->andWhere('a = :author')
            ->setParameter('author', $author)
            ->orderBy('b.publishedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les livres par éditeur
     */
    public function findByPublisher(Publisher $publisher): array
    {
        return $this->createQueryBuilder('b')
            ->andWhere('b.publisher = :publisher')
            ->setParameter('publisher', $publisher)
            ->orderBy('b.publishedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les livres par ISBN
     */
    public function findByIsbn(string $isbn): ?Book
    {
        return $this->createQueryBuilder('b')
            ->andWhere('b.isbn = :isbn')
            ->setParameter('isbn', $isbn)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Trouve les livres par fourchette de prix (depuis l'inventaire)
     */
    public function findByPriceRange(float $minPrice, float $maxPrice): array
    {
        return $this->createQueryBuilder('b')
            ->leftJoin('b.inventory', 'i')
            ->andWhere('i.price BETWEEN :min AND :max')
            ->setParameter('min', $minPrice)
            ->setParameter('max', $maxPrice)
            ->orderBy('i.price', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les livres disponibles en stock
     */
    public function findAvailableBooks(): array
    {
        return $this->createQueryBuilder('b')
            ->leftJoin('b.inventory', 'i')
            ->andWhere('i.quantity > i.reservedQuantity')
            ->andWhere('i.status != :discontinued')
            ->setParameter('discontinued', 'discontinued')
            ->orderBy('b.title', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les nouveautés (récemment ajoutés)
     */
    public function findNewReleases(int $limit = 10): array
    {
        return $this->createQueryBuilder('b')
            ->orderBy('b.publishedAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les livres les mieux notés
     */
    public function findBestRated(int $limit = 10): array
    {
        return $this->createQueryBuilder('b')
            ->leftJoin('b.reviews', 'r')
            ->addSelect('AVG(r.rating) as avgRating')
            ->having('avgRating >= 4')
            ->groupBy('b.id')
            ->orderBy('avgRating', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les livres populaires (plus d'avis)
     */
    public function findPopularBooks(int $limit = 10): array
    {
        return $this->createQueryBuilder('b')
            ->leftJoin('b.reviews', 'r')
            ->addSelect('COUNT(r.id) as reviewCount')
            ->groupBy('b.id')
            ->having('reviewCount > 0')
            ->orderBy('reviewCount', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les livres par fourchette de pages
     */
    public function findByPageRange(int $minPages, int $maxPages): array
    {
        return $this->createQueryBuilder('b')
            ->andWhere('b.pages BETWEEN :min AND :max')
            ->setParameter('min', $minPages)
            ->setParameter('max', $maxPages)
            ->orderBy('b.pages', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les livres par année de publication
     */
    public function findByPublicationYear(int $year): array
    {
        return $this->createQueryBuilder('b')
            ->andWhere('YEAR(b.publishedAt) = :year')
            ->setParameter('year', $year)
            ->orderBy('b.publishedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Obtient les statistiques des livres
     */
    public function getBookStats(): array
    {
        $totalBooks = $this->createQueryBuilder('b')
            ->select('COUNT(b.id)')
            ->getQuery()
            ->getSingleScalarResult();

        $booksByCategory = $this->createQueryBuilder('b')
            ->select('c.name as categoryName', 'COUNT(b.id) as count')
            ->leftJoin('b.category', 'c')
            ->groupBy('c.id')
            ->orderBy('count', 'DESC')
            ->getQuery()
            ->getResult();

        $booksInStock = $this->createQueryBuilder('b')
            ->select('COUNT(b.id)')
            ->leftJoin('b.inventory', 'i')
            ->andWhere('i.quantity > 0')
            ->getQuery()
            ->getSingleScalarResult();

        return [
            'total_books' => (int)$totalBooks,
            'books_in_stock' => (int)($booksInStock ?? 0),
            'by_category' => $booksByCategory,
        ];
    }

    /**
     * Recherche avancée avec tous les filtres
     */
    public function advancedSearch(array $criteria): array
    {
        $qb = $this->createQueryBuilder('b')
            ->leftJoin('b.authors', 'a')
            ->leftJoin('b.category', 'c')
            ->leftJoin('b.publisher', 'p')
            ->leftJoin('b.inventory', 'i');

        if (isset($criteria['title']) && !empty($criteria['title'])) {
            $qb->andWhere('b.title LIKE :title')
               ->setParameter('title', '%' . $criteria['title'] . '%');
        }

        if (isset($criteria['author']) && !empty($criteria['author'])) {
            $qb->andWhere('a.name LIKE :author')
               ->setParameter('author', '%' . $criteria['author'] . '%');
        }

        if (isset($criteria['category']) && !empty($criteria['category'])) {
            $qb->andWhere('c.id = :category')
               ->setParameter('category', $criteria['category']);
        }

        if (isset($criteria['publisher']) && !empty($criteria['publisher'])) {
            $qb->andWhere('p.id = :publisher')
               ->setParameter('publisher', $criteria['publisher']);
        }

        if (isset($criteria['minPrice']) && isset($criteria['maxPrice'])) {
            $qb->andWhere('i.price BETWEEN :minPrice AND :maxPrice')
               ->setParameter('minPrice', $criteria['minPrice'])
               ->setParameter('maxPrice', $criteria['maxPrice']);
        }

        if (isset($criteria['inStock']) && $criteria['inStock']) {
            $qb->andWhere('i.quantity > i.reservedQuantity');
        }

        if (isset($criteria['minRating']) && !empty($criteria['minRating'])) {
            $qb->leftJoin('b.reviews', 'r')
               ->addSelect('AVG(r.rating) as avgRating')
               ->groupBy('b.id')
               ->having('avgRating >= :minRating')
               ->setParameter('minRating', $criteria['minRating']);
        }

        $orderBy = $criteria['orderBy'] ?? 'title';
        $orderDirection = $criteria['orderDirection'] ?? 'ASC';

        switch ($orderBy) {
            case 'price':
                $qb->orderBy('i.price', $orderDirection);
                break;
            case 'published':
                $qb->orderBy('b.publishedAt', $orderDirection);
                break;
            case 'rating':
                $qb->leftJoin('b.reviews', 'r2')
                   ->addSelect('AVG(r2.rating) as sortRating')
                   ->groupBy('b.id')
                   ->orderBy('sortRating', $orderDirection);
                break;
            default:
                $qb->orderBy('b.title', $orderDirection);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Trouve les livres favoris d'un utilisateur
     */
    public function findFavoritesByUser($userId): array
    {
        return $this->createQueryBuilder('b')
            ->leftJoin('b.favoritedByUsers', 'u')
            ->andWhere('u.id = :userId')
            ->setParameter('userId', $userId)
            ->orderBy('b.title', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les livres similaires (même catégorie, auteurs similaires)
     */
    public function findSimilarBooks(Book $book, int $limit = 5): array
    {
        return $this->createQueryBuilder('b')
            ->leftJoin('b.authors', 'a')
            ->leftJoin('b.category', 'c')
            ->andWhere('b.id != :bookId')
            ->andWhere('c = :category OR a IN (:authors)')
            ->setParameter('bookId', $book->getId())
            ->setParameter('category', $book->getCategory())
            ->setParameter('authors', $book->getAuthors()->toArray())
            ->orderBy('b.rating', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Compte les livres par statut d'inventaire
     */
    public function countByInventoryStatus(): array
    {
        $results = $this->createQueryBuilder('b')
            ->select('i.status', 'COUNT(b.id) as count')
            ->leftJoin('b.inventory', 'i')
            ->groupBy('i.status')
            ->getQuery()
            ->getResult();

        $counts = [];
        foreach ($results as $result) {
            $counts[$result['status'] ?? 'no_inventory'] = (int)$result['count'];
        }

        return $counts;
    }

    //    /**
    //     * @return Book[] Returns an array of Book objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('b')
    //            ->andWhere('b.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('b.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Book
    //    {
    //        return $this->createQueryBuilder('b')
    //            ->andWhere('b.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}