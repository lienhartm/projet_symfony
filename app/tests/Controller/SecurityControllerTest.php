<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use App\Entity\User;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class SecurityControllerTest extends WebTestCase
{
    public function testPageConnexionAccessibleSansAuthentification(): void
    {
        $client = static::createClient();

        $client->request('GET', '/login');

        self::assertResponseIsSuccessful();

        self::assertSelectorTextContains('h1', 'Bibliothèque');
        self::assertSelectorExists('form[method="post"]');
        self::assertSelectorExists('input[name="_username"]');
        self::assertSelectorExists('input[name="_password"]');
        self::assertSelectorExists('input[name="_csrf_token"]');
    }

    public function testAccueilRedirigeVersConnexionSansAuthentification(): void
    {
        $client = static::createClient();

        $client->request('GET', '/');

        self::assertResponseRedirects('/login');
    }

    public function testConnexionRefuseIdentifiantsIncorrects(): void
    {
        $client = static::createClient();

        // Afficher le formulaire pour récupérer le jeton CSRF.
        $crawler = $client->request('GET', '/login');

        $form = $crawler->selectButton('Se connecter')->form([
            '_username' => 'inexistant@example.test',
            '_password' => 'mot-de-passe-incorrect',
        ]);

        // Soumettre le formulaire.
        $client->submit($form);

        // Suivre la redirection vers la page de connexion.
        $client->followRedirect();

        // Vérifier que la connexion est refusée.
        self::assertResponseIsSuccessful();

        self::assertSelectorTextContains(
            '.alert-danger',
            'Identifiants incorrects.'
        );
    }

    public function testConnexionAccepteIdentifiantsCorrects(): void
    {
        $client = static::createClient();

        $container = static::getContainer();

        $entityManager = $container->get(\Doctrine\ORM\EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(4));
        $email = 'test-login-' . $suffixe . '@example.test';
        $motDePasse = 'MotDePasseTest-2026!';

        $utilisateur = new User();
        $utilisateur
            ->setEmail($email)
            ->setNom('Test')
            ->setPrenom('Connexion')
            ->setRoles(['ROLE_USER']);

        $hasher = $container->get(UserPasswordHasherInterface::class);
        $utilisateur->setPassword(
            $hasher->hashPassword($utilisateur, $motDePasse)
        );

        $entityManager->persist($utilisateur);
        $entityManager->flush();

        // Afficher le formulaire et récupérer le jeton CSRF.
        $crawler = $client->request('GET', '/login');

        $form = $crawler->selectButton('Se connecter')->form([
            '_username' => $email,
            '_password' => $motDePasse,
        ]);

        // Soumettre les identifiants.
        $client->submit($form);

        // Vérifier la redirection vers le tableau de bord.
        self::assertResponseRedirects('/');

        $client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains(
            'h1',
            'Tableau de bord administrateur'
        );

        // Recharger l'utilisateur dans le contexte Doctrine courant.
        $entityManager->clear();

        $utilisateurASupprimer = $entityManager
            ->getRepository(User::class)
            ->findOneBy(['email' => $email]);

        if ($utilisateurASupprimer !== null) {
            $entityManager->remove($utilisateurASupprimer);
            $entityManager->flush();
        }
    }
}
