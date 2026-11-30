<?php

namespace App\Tests\Integration;

use App\Entity\Adherent;
use App\Entity\Categorie;
use App\Entity\Emprunt;
use App\Entity\Livre;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class EmpruntPersistenceTest extends KernelTestCase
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

    public function testPersistanceEtRechargementEmpruntAvecSesRelations(): void
    {
        $suffixe = bin2hex(random_bytes(4));

        // Création de la catégorie.
        $categorie = new Categorie();
        $categorie
            ->setNom('Catégorie emprunt ' . $suffixe)
            ->setDescription('Catégorie créée pour un test d’intégration.');

        // Création du livre.
        $livre = new Livre();
        $livre
            ->setTitre('Livre emprunt test')
            ->setAuteur('Auteur intégration')
            ->setIsbn('978' . str_pad(
                (string) hexdec($suffixe),
                10,
                '0',
                STR_PAD_LEFT
            ))
            ->setAnneePublication(2026)
            ->setCategorie($categorie);

        // Création de l'adhérent.
        $adherent = new Adherent();
        $adherent
            ->setNom('Test')
            ->setPrenom('Intégration')
            ->setEmail('integration-' . $suffixe . '@example.test')
            ->setNumeroAdherent('INT-' . $suffixe)
            ->setDateInscription(new \DateTimeImmutable('today'));

        // Création de l'emprunt.
        $dateEmprunt = new \DateTimeImmutable('today');

        $emprunt = new Emprunt();
        $emprunt
            ->setDateEmprunt($dateEmprunt)
            ->setDateRetourPrevue($dateEmprunt->modify('+14 days'))
            ->setDateRetourEffective(null)
            ->setLivre($livre)
            ->setAdherent($adherent);

        // Persistance.
        $this->entityManager->persist($categorie);
        $this->entityManager->persist($livre);
        $this->entityManager->persist($adherent);
        $this->entityManager->persist($emprunt);
        $this->entityManager->flush();

        $empruntId = $emprunt->getId();

        self::assertNotNull($empruntId);

        // Force une nouvelle lecture depuis la base de données.
        $this->entityManager->clear();

        $empruntRecharge = $this->entityManager
            ->getRepository(Emprunt::class)
            ->find($empruntId);

        self::assertNotNull($empruntRecharge);

        // Vérification des dates.
        self::assertSame(
            $dateEmprunt->format('Y-m-d'),
            $empruntRecharge->getDateEmprunt()->format('Y-m-d')
        );

        self::assertSame(
            $dateEmprunt->modify('+14 days')->format('Y-m-d'),
            $empruntRecharge->getDateRetourPrevue()->format('Y-m-d')
        );

        self::assertNull($empruntRecharge->getDateRetourEffective());

        // Vérification de la relation Livre.
        self::assertSame(
            'Livre emprunt test',
            $empruntRecharge->getLivre()->getTitre()
        );

        // Vérification de la relation Adherent.
        self::assertSame(
            'integration-' . $suffixe . '@example.test',
            $empruntRecharge->getAdherent()->getEmail()
        );

        self::assertSame(
            'INT-' . $suffixe,
            $empruntRecharge->getAdherent()->getNumeroAdherent()
        );
    }
}
