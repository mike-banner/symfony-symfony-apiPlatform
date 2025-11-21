<?php

namespace App\Repository\Library;

use App\Entity\Library\Author;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Author>
 *
 * @method Author|null find($id, $lockMode = null, $lockVersion = null)
 * @method Author|null findOneBy(array $criteria, array $orderBy = null)
 * @method Author[]    findAll()
 * @method Author[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AuthorRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Author::class);
    }

    /**
     * Exemple de requête personnalisée :
     * Trouve les auteurs par nationalité.
     *
     * @param string $nationality
     * @return Author[]
     */
    public function findByNationality(string $nationality): array
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.nationality = :nationality')
            ->setParameter('nationality', $nationality)
            ->orderBy('a.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Exemple de recherche partielle par nom.
     *
     * @param string $name
     * @return Author[]
     */
    public function searchByName(string $name): array
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.name LIKE :name')
            ->setParameter('name', '%' . $name . '%')
            ->orderBy('a.name', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
