<?php

namespace App\Repository;

use App\Entity\Adherent;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Adherent>
 */
class AdherentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Adherent::class);
    }

    /**
     * Recherche des adhérents par nom, prénom, email ou numéro.
     *
     * @return Adherent[]
     */
    public function rechercher(?string $terme): array
    {
        $queryBuilder = $this->createQueryBuilder('a')
            // AdherentRepository.php
            ->orderBy('a.nom', 'Asc')
            ->addOrderBy('a.prenom', 'ASC');

        if ($terme !== null && $terme !== '') {
            $queryBuilder
                ->andWhere(
                    'a.nom LIKE :terme
                    OR a.prenom LIKE :terme
                    OR a.email LIKE :terme
                    OR a.numeroAdherent LIKE :terme'
                )
                ->setParameter('terme', '%' . $terme . '%');
        }

        return $queryBuilder->getQuery()->getResult();
    }
}
