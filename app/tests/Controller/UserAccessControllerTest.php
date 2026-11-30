<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class UserAccessControllerTest extends WebTestCase
{
    private EntityManagerInterface $entityManager;
    private Connection $connection;
    private KernelBrowser $client;

    protected function setUp(): void
    {
        parent::setUp();

        // Démarrer le client HTTP avant d'accéder au conteneur.
        $this->client = static::createClient();

        $this->entityManager = static::getContainer()
            ->get(EntityManagerInterface::class);

        $this->connection = $this->entityManager->getConnection();

        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        if ($this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }

        parent::tearDown();
    }

    public function testUtilisateurStandardNePeutPasAccederAuxUtilisateurs(): void
    {
        $suffixe = bin2hex(random_bytes(4));

        $utilisateur = new User();
        $utilisateur
            ->setEmail('test-user-' . $suffixe . '@example.test')
            ->setNom('Test')
            ->setPrenom('Utilisateur')
            ->setPassword('hash-fictif-non-utilise')
            ->setRoles([]);

        $this->entityManager->persist($utilisateur);
        $this->entityManager->flush();

        self::assertContains('ROLE_USER', $utilisateur->getRoles());
        self::assertNotContains('ROLE_ADMIN', $utilisateur->getRoles());

        $this->client->loginUser($utilisateur);

        $this->client->request('GET', '/utilisateurs/');

        self::assertResponseStatusCodeSame(403);
    }

    public function testAdministrateurPeutAccederAuxUtilisateurs(): void
    {
        $suffixe = bin2hex(random_bytes(4));

        $administrateur = new User();
        $administrateur
            ->setEmail('test-admin-' . $suffixe . '@example.test')
            ->setNom('Test')
            ->setPrenom('Administrateur')
            ->setPassword('hash-fictif-non-utilise')
            ->setRoles(['ROLE_ADMIN']);

        $this->entityManager->persist($administrateur);
        $this->entityManager->flush();

        $this->client->loginUser($administrateur);

        $this->client->request('GET', '/utilisateurs/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Gestion des utilisateurs');
    }

}
