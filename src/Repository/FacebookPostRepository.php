<?php

namespace App\Repository;

use App\Entity\FacebookPost;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<FacebookPost>
 */
class FacebookPostRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, FacebookPost::class);
    }

    /**
     * @return list<FacebookPost>
     */
    public function findVisible(): array
    {
        return $this->createVisibleQueryBuilder()
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<FacebookPost>
     */
    public function findVisibleByCategorie(string $categorie): array
    {
        return $this->createVisibleQueryBuilder()
            ->andWhere('p.categorie = :categorie')
            ->setParameter('categorie', $categorie)
            ->getQuery()
            ->getResult();
    }

    /**
     * @param list<string> $categories
     *
     * @return list<FacebookPost>
     */
    public function findVisibleByCategories(array $categories): array
    {
        return $this->createVisibleQueryBuilder()
            ->andWhere('p.categorie IN (:categories)')
            ->setParameter('categories', $categories)
            ->getQuery()
            ->getResult();
    }

    // Les publications sans ordre passent après les autres, puis l'id départage les ex æquo.
    private function createVisibleQueryBuilder(): QueryBuilder
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.cache = false')
            ->addSelect('CASE WHEN p.ordre IS NULL THEN 1 ELSE 0 END AS HIDDEN ordre_null')
            ->orderBy('ordre_null', 'ASC')
            ->addOrderBy('p.ordre', 'ASC')
            ->addOrderBy('p.id', 'ASC');
    }
}
