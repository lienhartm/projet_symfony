<?php

namespace App\Tests\Integration;

use App\Entity\Adherent;
use App\Entity\Categorie;
use App\Entity\Emprunt;
use App\Entity\Livre;
use App\Service\EmpruntService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class EmpruntServiceIntegrationTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    private EmpruntService $empruntService;

    protected function setUp(): void
    {
        parent::setUp();

        $container = static::getContainer();

        $this->entityManager = $container
            ->get(EntityManagerInterface::class);

        $this->empruntService = $container
            ->get(EmpruntService::class);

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

    public function testCreationReelleEmpruntAvecPersistanceEnBase(): void
    {
        $suffixe = bin2hex(random_bytes(4));

        // Création de la catégorie.
        $categorie = new Categorie();
        $categorie
            ->setNom('Service intégration ' . $suffixe)
            ->setDescription('Catégorie de test.');

        // Création du livre.
        $livre = new Livre();
        $livre
            ->setTitre('Livre service intégration')
            ->setAuteur('Auteur test')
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
            ->setPrenom('Service')
            ->setEmail('service-' . $suffixe . '@example.test')
            ->setNumeroAdherent('SRV-' . $suffixe)
            ->setDateInscription(new \DateTimeImmutable('today'));

        $this->entityManager->persist($categorie);
        $this->entityManager->persist($livre);
        $this->entityManager->persist($adherent);
        $this->entityManager->flush();

        // Création de l'emprunt par le véritable service.
        $dateRetourPrevue = new \DateTimeImmutable('+14 days');

        $emprunt = $this->empruntService->creerEmprunt(
            $livre,
            $adherent,
            $dateRetourPrevue
        );

        self::assertNotNull($emprunt->getId());

        // Vérification de l'emprunt en base après rechargement.
        $empruntId = $emprunt->getId();

        $this->entityManager->clear();

        $empruntRecharge = $this->entityManager
            ->getRepository(Emprunt::class)
            ->find($empruntId);

        self::assertNotNull($empruntRecharge);
        self::assertSame(
            'Livre service intégration',
            $empruntRecharge->getLivre()->getTitre()
        );
        self::assertSame(
            'service-' . $suffixe . '@example.test',
            $empruntRecharge->getAdherent()->getEmail()
        );
        self::assertNull($empruntRecharge->getDateRetourEffective());

        // Vérification de la disponibilité du livre.
        self::assertTrue(
            $this->entityManager
                ->getRepository(Emprunt::class)
                ->hasEmpruntEnCoursPourLivre(
                    $empruntRecharge->getLivre()
                )
        );
    }

    public function testRefusSecondEmpruntSurLivreDejaEmprunte(): void
    {
        $suffixe = bin2hex(random_bytes(4));

        // Création de la catégorie.
        $categorie = new Categorie();
        $categorie
            ->setNom('Refus emprunt ' . $suffixe)
            ->setDescription('Catégorie de test.');

        // Création du livre.
        $livre = new Livre();
        $livre
            ->setTitre('Livre indisponible')
            ->setAuteur('Auteur test')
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
            ->setPrenom('Disponibilité')
            ->setEmail('refus-' . $suffixe . '@example.test')
            ->setNumeroAdherent('REF-' . $suffixe)
            ->setDateInscription(new \DateTimeImmutable('today'));

        $this->entityManager->persist($categorie);
        $this->entityManager->persist($livre);
        $this->entityManager->persist($adherent);
        $this->entityManager->flush();

        $dateRetourPrevue = new \DateTimeImmutable('+14 days');

        // Premier emprunt : il doit réussir.
        $premierEmprunt = $this->empruntService->creerEmprunt(
            $livre,
            $adherent,
            $dateRetourPrevue
        );

        self::assertNotNull($premierEmprunt->getId());

        // Deuxième emprunt : il doit être refusé.
        try {
            $this->empruntService->creerEmprunt(
                $livre,
                $adherent,
                $dateRetourPrevue
            );

            self::fail('Un second emprunt aurait dû être refusé.');
        } catch (\DomainException $exception) {
            self::assertSame(
                'Ce livre est déjà emprunté et n’est plus disponible.',
                $exception->getMessage()
            );
        }

        // Vérification : un seul emprunt existe pour ce livre.
        $emprunts = $this->entityManager
            ->getRepository(Emprunt::class)
            ->findBy(['livre' => $livre]);

        self::assertCount(1, $emprunts);
    }

    public function testEnregistrementRetourEtDisponibiliteDuLivre(): void
    {
        $suffixe = bin2hex(random_bytes(4));

        // Création de la catégorie.
        $categorie = new Categorie();
        $categorie
            ->setNom('Retour intégration ' . $suffixe)
            ->setDescription('Catégorie de test.');

        // Création du livre.
        $livre = new Livre();
        $livre
            ->setTitre('Livre retour intégration')
            ->setAuteur('Auteur test')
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
            ->setPrenom('Retour')
            ->setEmail('retour-' . $suffixe . '@example.test')
            ->setNumeroAdherent('RET-' . $suffixe)
            ->setDateInscription(new \DateTimeImmutable('today'));

        $this->entityManager->persist($categorie);
        $this->entityManager->persist($livre);
        $this->entityManager->persist($adherent);
        $this->entityManager->flush();

        // Création de l'emprunt.
        $emprunt = $this->empruntService->creerEmprunt(
            $livre,
            $adherent,
            new \DateTimeImmutable('+14 days')
        );

        self::assertNull($emprunt->getDateRetourEffective());

        // Enregistrement du retour par le véritable service.
        $this->empruntService->enregistrerRetour($emprunt);

        // Vérification après rechargement depuis MariaDB.
        $empruntId = $emprunt->getId();

        $this->entityManager->clear();

        $empruntRecharge = $this->entityManager
            ->getRepository(Emprunt::class)
            ->find($empruntId);

        self::assertNotNull($empruntRecharge);
        self::assertNotNull($empruntRecharge->getDateRetourEffective());

        self::assertSame(
            (new \DateTimeImmutable('today'))->format('Y-m-d'),
            $empruntRecharge->getDateRetourEffective()->format('Y-m-d')
        );

        // Le livre doit maintenant être disponible.
        self::assertFalse(
            $this->entityManager
                ->getRepository(Emprunt::class)
                ->hasEmpruntEnCoursPourLivre(
                    $empruntRecharge->getLivre()
                )
        );
    }

    public function testRefusSecondRetourSurEmpruntDejaTermine(): void
    {
        $suffixe = bin2hex(random_bytes(4));

        $categorie = new Categorie();
        $categorie
            ->setNom('Second retour ' . $suffixe)
            ->setDescription('Catégorie de test.');

        $livre = new Livre();
        $livre
            ->setTitre('Livre second retour')
            ->setAuteur('Auteur test')
            ->setIsbn('978' . str_pad(
                (string) hexdec($suffixe),
                10,
                '0',
                STR_PAD_LEFT
            ))
            ->setAnneePublication(2026)
            ->setCategorie($categorie);

        $adherent = new Adherent();
        $adherent
            ->setNom('Test')
            ->setPrenom('Second retour')
            ->setEmail('second-retour-' . $suffixe . '@example.test')
            ->setNumeroAdherent('SRT-' . $suffixe)
            ->setDateInscription(new \DateTimeImmutable('today'));

        $this->entityManager->persist($categorie);
        $this->entityManager->persist($livre);
        $this->entityManager->persist($adherent);
        $this->entityManager->flush();

        // Création de l'emprunt.
        $emprunt = $this->empruntService->creerEmprunt(
            $livre,
            $adherent,
            new \DateTimeImmutable('+14 days')
        );

        // Premier retour : il doit réussir.
        $this->empruntService->enregistrerRetour($emprunt);

        $dateRetourInitiale = $emprunt->getDateRetourEffective();

        self::assertNotNull($dateRetourInitiale);

        // Deuxième retour : il doit être refusé.
        try {
            $this->empruntService->enregistrerRetour($emprunt);

            self::fail('Un second retour aurait dû être refusé.');
        } catch (\DomainException $exception) {
            self::assertSame(
                'Ce livre a déjà été retourné.',
                $exception->getMessage()
            );
        }

        // Vérification que la date initiale n'a pas été modifiée.
        self::assertSame(
            $dateRetourInitiale->format('Y-m-d'),
            $emprunt->getDateRetourEffective()->format('Y-m-d')
        );
    }
}
