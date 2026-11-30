<?php

namespace App\Tests\Integration;

use App\Entity\Categorie;
use App\Entity\Livre;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class DoctrinePersistenceTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->entityManager = static::getContainer()
            ->get(EntityManagerInterface::class);

        $this->entityManager
            ->getConnection()
            ->beginTransaction();
    }

    protected function tearDown(): void
    {
        if ($this->entityManager->getConnection()->isTransactionActive()) {
            $this->entityManager
                ->getConnection()
                ->rollBack();
        }

        parent::tearDown();
    }

    public function testPersistanceEtLectureLivreAvecCategorie(): void
    {
        $suffixe = bin2hex(random_bytes(4));

        $categorie = new Categorie();
        $categorie
            ->setNom('Test intégration ' . $suffixe)
            ->setDescription('Catégorie créée pendant un test.');

        $livre = new Livre();
        $livre
            ->setTitre('Livre de test')
            ->setAuteur('Auteur de test')
            ->setIsbn('978' . str_pad((string) hexdec($suffixe), 10, '0', STR_PAD_LEFT))
            ->setAnneePublication(2026)
            ->setCategorie($categorie);

        $this->entityManager->persist($categorie);
        $this->entityManager->persist($livre);
        $this->entityManager->flush();

        $livreId = $livre->getId();

        self::assertNotNull($livreId);

        // On vide l'EntityManager pour forcer une vraie lecture SQL.
        $this->entityManager->clear();

        $livreRecharge = $this->entityManager
            ->getRepository(Livre::class)
            ->find($livreId);

        self::assertNotNull($livreRecharge);
        self::assertSame('Livre de test', $livreRecharge->getTitre());
        self::assertSame('Auteur de test', $livreRecharge->getAuteur());
        self::assertSame(
            'Test intégration ' . $suffixe,
            $livreRecharge->getCategorie()->getNom()
        );
    }
}
