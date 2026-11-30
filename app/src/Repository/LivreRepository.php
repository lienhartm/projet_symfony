<?php

namespace App\Repository;

use App\Entity\Livre;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use SortDirection;

/**
 * @extends ServiceEntityRepository<Livre>
 */
class LivreRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Livre::class);
    }

    /**
     * Recherche des livres par titre, auteur et catégorie.
     *
     * @return Livre[]
     */
    public function rechercher(?string $terme, ?int $categorieId): array
    {
        $queryBuilder = $this->createQueryBuilder('l')
            ->leftJoin('l.categorie', 'c')
            ->addSelect('c')
            ->orderBy('l.titre', SortDirection::Ascending);

        if ($terme !== null && $terme !== '') {
            $queryBuilder
                ->andWhere('l.titre LIKE :terme OR l.auteur LIKE :terme')
                ->setParameter('terme', '%' . $terme . '%');
        }

        if ($categorieId !== null) {
            $queryBuilder
                ->andWhere('c.id = :categorieId')
                ->setParameter('categorieId', $categorieId);
        }

        return $queryBuilder->getQuery()->getResult();
    }
}
