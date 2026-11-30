<?php

namespace App\Repository;

use App\Entity\Adherent;
use App\Entity\Emprunt;
use App\Entity\Livre;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use SortDirection;

/**
 * @extends ServiceEntityRepository<Emprunt>
 */
class EmpruntRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Emprunt::class);
    }

    /**
     * Récupère tous les emprunts en cours.
     *
     * @return Emprunt[]
     */
    public function findEnCours(): array
    {
        return $this->createQueryBuilder('e')
            ->leftJoin('e.livre', 'l')
            ->addSelect('l')
            ->leftJoin('e.adherent', 'a')
            ->addSelect('a')
            ->andWhere('e.dateRetourEffective IS NULL')
            ->orderBy('e.dateRetourPrevue', SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère tous les emprunts terminés.
     *
     * @return Emprunt[]
     */
    public function findTermines(): array
    {
        return $this->createQueryBuilder('e')
            ->leftJoin('e.livre', 'l')
            ->addSelect('l')
            ->leftJoin('e.adherent', 'a')
            ->addSelect('a')
            ->andWhere('e.dateRetourEffective IS NOT NULL')
            ->orderBy('e.dateRetourEffective', SortDirection::Descending)
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère l'historique complet d'un adhérent.
     *
     * @return Emprunt[]
     */
    public function findHistoriqueAdherent(Adherent $adherent): array
    {
        return $this->createQueryBuilder('e')
            ->leftJoin('e.livre', 'l')
            ->addSelect('l')
            ->andWhere('e.adherent = :adherent')
            ->setParameter('adherent', $adherent)
            ->orderBy('e.dateEmprunt', SortDirection::Descending)
            ->getQuery()
            ->getResult();
    }

    /**
     * Vérifie si un livre possède déjà un emprunt en cours.
     */
    public function hasEmpruntEnCoursPourLivre(Livre $livre): bool
    {
        $nombre = $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->andWhere('e.livre = :livre')
            ->andWhere('e.dateRetourEffective IS NULL')
            ->setParameter('livre', $livre)
            ->getQuery()
            ->getSingleScalarResult();

        return (int) $nombre > 0;
    }
    
    /**
     * Compte les emprunts actuellement en cours.
     */
    public function countEnCours(): int
    {
        return (int) $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->andWhere('e.dateRetourEffective IS NULL')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Compte les emprunts en retard.
     */
    public function countEnRetard(): int
    {
        return (int) $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->andWhere('e.dateRetourEffective IS NULL')
            ->andWhere('e.dateRetourPrevue < CURRENT_DATE()')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Récupère les cinq derniers emprunts enregistrés.
     *
     * @return Emprunt[]
     */
    public function findDerniersEmprunts(): array
    {
        return $this->createQueryBuilder('e')
            ->leftJoin('e.livre', 'l')
            ->addSelect('l')
            ->leftJoin('e.adherent', 'a')
            ->addSelect('a')
            ->orderBy('e.dateEmprunt', SortDirection::Descending)
            ->addOrderBy('e.id', SortDirection::Descending)
            ->setMaxResults(5)
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère l'historique complet des emprunts d'un livre.
     *
     * @return Emprunt[]
     */
    public function findHistoriqueLivre(Livre $livre): array
    {
        return $this->createQueryBuilder('e')
            ->leftJoin('e.adherent', 'a')
            ->addSelect('a')
            ->andWhere('e.livre = :livre')
            ->setParameter('livre', $livre)
            ->orderBy('e.dateEmprunt', SortDirection::Descending)
            ->getQuery()
            ->getResult();
    }
    
    /**
     * Compte les emprunts en cours d'un adhérent.
     */
    public function countEnCoursPourAdherent(Adherent $adherent): int
    {
        return (int) $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->andWhere('e.adherent = :adherent')
            ->andWhere('e.dateRetourEffective IS NULL')
            ->setParameter('adherent', $adherent)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Compte les emprunts en retard d'un adhérent.
     */
    public function countEnRetardPourAdherent(Adherent $adherent): int
    {
        return (int) $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->andWhere('e.adherent = :adherent')
            ->andWhere('e.dateRetourEffective IS NULL')
            ->andWhere('e.dateRetourPrevue < CURRENT_DATE()')
            ->setParameter('adherent', $adherent)
            ->getQuery()
            ->getSingleScalarResult();
    }

}
