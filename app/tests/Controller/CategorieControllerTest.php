<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Entity\Categorie;
use App\Entity\Livre;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class CategorieControllerTest extends WebTestCase
{
    public function testFormulaireCreationCategorieEstAccessible(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(5));
        $emailUser = 'test-categorie-' . $suffixe . '@example.test';

        $user = new User();
        $user->setEmail($emailUser);
        $user->setPassword('mot-de-passe-test');
        $user->setNom('Test');
        $user->setPrenom('Categorie');
        $user->setRoles(['ROLE_USER']);

        $entityManager->persist($user);
        $entityManager->flush();

        try {
            $client->loginUser($user);

            $crawler = $client->request('GET', '/categories/nouvelle');

            self::assertResponseIsSuccessful();
            self::assertSelectorTextContains('h1', 'Nouvelle catégorie');

            self::assertCount(1, $crawler->filter('input[name="categorie[nom]"]'));
            self::assertCount(1, $crawler->filter('textarea[name="categorie[description]"]'));

            self::assertCount(
                1,
                $crawler->selectButton('Enregistrer')
            );
        } finally {
            $entityManager->clear();

            $userASupprimer = $entityManager
                ->getRepository(User::class)
                ->findOneBy(['email' => $emailUser]);

            if ($userASupprimer !== null) {
                $entityManager->remove($userASupprimer);
                $entityManager->flush();
            }
        }
    }

    public function testCreationCategorieEnregistreLesDonneesEnBase(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(5));
        $emailUser = 'test-creation-categorie-' . $suffixe . '@example.test';
        $nomCategorie = 'Categorie test ' . $suffixe;
        $description = 'Description de la catégorie de test.';

        $user = new User();
        $user->setEmail($emailUser);
        $user->setPassword('mot-de-passe-test');
        $user->setNom('Test');
        $user->setPrenom('Creation');
        $user->setRoles(['ROLE_USER']);

        $entityManager->persist($user);
        $entityManager->flush();

        try {
            $client->loginUser($user);

            $crawler = $client->request('GET', '/categories/nouvelle');

            $form = $crawler->selectButton('Enregistrer')->form();

            $form['categorie[nom]'] = $nomCategorie;
            $form['categorie[description]'] = $description;

            $client->submit($form);

            self::assertResponseRedirects('/categories/');

            $entityManager->clear();

            $categorieCreee = $entityManager
                ->getRepository(Categorie::class)
                ->findOneBy(['nom' => $nomCategorie]);

            self::assertNotNull($categorieCreee);
            self::assertSame($nomCategorie, $categorieCreee->getNom());
            self::assertSame($description, $categorieCreee->getDescription());
        } finally {
            $entityManager->clear();

            $categorieASupprimer = $entityManager
                ->getRepository(Categorie::class)
                ->findOneBy(['nom' => $nomCategorie]);

            if ($categorieASupprimer !== null) {
                $entityManager->remove($categorieASupprimer);
            }

            $userASupprimer = $entityManager
                ->getRepository(User::class)
                ->findOneBy(['email' => $emailUser]);

            if ($userASupprimer !== null) {
                $entityManager->remove($userASupprimer);
            }

            $entityManager->flush();
        }
    }

    public function testCreationCategorieSansDescription(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(5));
        $emailUser = 'test-categorie-vide-' . $suffixe . '@example.test';
        $nomCategorie = 'Categorie sans description ' . $suffixe;

        $user = new User();
        $user->setEmail($emailUser);
        $user->setPassword('mot-de-passe-test');
        $user->setNom('Test');
        $user->setPrenom('Description');
        $user->setRoles(['ROLE_USER']);

        $entityManager->persist($user);
        $entityManager->flush();

        try {
            $client->loginUser($user);

            $crawler = $client->request('GET', '/categories/nouvelle');

            $form = $crawler->selectButton('Enregistrer')->form();

            $form['categorie[nom]'] = $nomCategorie;
            $form['categorie[description]'] = '';

            $client->submit($form);

            self::assertResponseRedirects('/categories/');

            $entityManager->clear();

            $categorieCreee = $entityManager
                ->getRepository(Categorie::class)
                ->findOneBy(['nom' => $nomCategorie]);

            self::assertNotNull($categorieCreee);
            self::assertSame($nomCategorie, $categorieCreee->getNom());
            self::assertNull($categorieCreee->getDescription());
        } finally {
            $entityManager->clear();

            $categorieASupprimer = $entityManager
                ->getRepository(Categorie::class)
                ->findOneBy(['nom' => $nomCategorie]);

            if ($categorieASupprimer !== null) {
                $entityManager->remove($categorieASupprimer);
            }

            $userASupprimer = $entityManager
                ->getRepository(User::class)
                ->findOneBy(['email' => $emailUser]);

            if ($userASupprimer !== null) {
                $entityManager->remove($userASupprimer);
            }

            $entityManager->flush();
        }
    }

    public function testCreationCategorieAvecNomExistantEstRefusee(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(5));
        $emailUser = 'test-doublon-categorie-' . $suffixe . '@example.test';
        $nomCategorie = 'Categorie doublon ' . $suffixe;

        $user = new User();
        $user->setEmail($emailUser);
        $user->setPassword('mot-de-passe-test');
        $user->setNom('Test');
        $user->setPrenom('Doublon');
        $user->setRoles(['ROLE_USER']);

        $categorieExistante = new Categorie();
        $categorieExistante->setNom($nomCategorie);
        $categorieExistante->setDescription('Catégorie déjà enregistrée.');

        $entityManager->persist($user);
        $entityManager->persist($categorieExistante);
        $entityManager->flush();

        $idCategorie = $categorieExistante->getId();

        try {
            $client->loginUser($user);

            $crawler = $client->request('GET', '/categories/nouvelle');

            $form = $crawler->selectButton('Enregistrer')->form();

            $form['categorie[nom]'] = $nomCategorie;
            $form['categorie[description]'] = 'Tentative de doublon.';

            $client->submit($form);

            self::assertResponseStatusCodeSame(422);

            self::assertSelectorTextContains(
                'form ul li',
                'Cette catégorie existe déjà.'
            );

            $entityManager->clear();

            $categories = $entityManager
                ->getRepository(Categorie::class)
                ->findBy(['nom' => $nomCategorie]);

            self::assertCount(1, $categories);
            self::assertSame($idCategorie, $categories[0]->getId());
        } finally {
            $entityManager->clear();

            $categorieASupprimer = $entityManager
                ->getRepository(Categorie::class)
                ->find($idCategorie);

            if ($categorieASupprimer !== null) {
                $entityManager->remove($categorieASupprimer);
            }

            $userASupprimer = $entityManager
                ->getRepository(User::class)
                ->findOneBy(['email' => $emailUser]);

            if ($userASupprimer !== null) {
                $entityManager->remove($userASupprimer);
            }

            $entityManager->flush();
       }
    }

    public function testListeDesCategoriesAfficheLesCategories(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(5));
        $emailUser = 'test-liste-categorie-' . $suffixe . '@example.test';
        $nomCategorie = 'Categorie liste ' . $suffixe;

        $user = new User();
        $user->setEmail($emailUser);
        $user->setPassword('mot-de-passe-test');
        $user->setNom('Test');
        $user->setPrenom('Liste');
        $user->setRoles(['ROLE_USER']);

        $categorie = new Categorie();
        $categorie->setNom($nomCategorie);
        $categorie->setDescription('Description de test de la catégorie.');

        $entityManager->persist($user);
        $entityManager->persist($categorie);
        $entityManager->flush();

        $idCategorie = $categorie->getId();

        try {
            $client->loginUser($user);

            $client->request('GET', '/categories/');

            self::assertResponseIsSuccessful();

            self::assertSelectorTextContains(
                'h1',
                'Gestion des catégories'
            );

            self::assertSelectorExists('table tbody tr');

            self::assertSelectorTextContains(
                'table tbody',
                $nomCategorie
            );

            self::assertSelectorTextContains(
                'table tbody',
                'Description de test de la catégorie.'
            );

            $nombreCategories = (int) trim(
                $client->getCrawler()
                    ->filter('.card-header .badge')
                    ->text()
            );

            self::assertGreaterThanOrEqual(1, $nombreCategories);

            self::assertSelectorTextContains(
                'table thead',
                'Nombre de livres'
            );

            self::assertSelectorTextContains(
                'a[href="/categories/nouvelle"]',
                'Nouvelle catégorie'
            );
        } finally {
            $entityManager->clear();

            $categorieASupprimer = $entityManager
                ->getRepository(Categorie::class)
                ->find($idCategorie);

            if ($categorieASupprimer !== null) {
                $entityManager->remove($categorieASupprimer);
            }

            $userASupprimer = $entityManager
                ->getRepository(User::class)
                ->findOneBy(['email' => $emailUser]);

            if ($userASupprimer !== null) {
                $entityManager->remove($userASupprimer);
            }

            $entityManager->flush();
        }
    }

    public function testModificationCategorieEnregistreLesModificationsEnBase(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(5));
        $emailUser = 'test-modification-categorie-' . $suffixe . '@example.test';
        $nomInitial = 'Categorie initiale ' . $suffixe;
        $nomModifie = 'Categorie modifiee ' . $suffixe;

        $user = new User();
        $user->setEmail($emailUser);
        $user->setPassword('mot-de-passe-test');
        $user->setNom('Test');
        $user->setPrenom('Modification');
        $user->setRoles(['ROLE_USER']);

        $categorie = new Categorie();
        $categorie->setNom($nomInitial);
        $categorie->setDescription('Description initiale.');

        $entityManager->persist($user);
        $entityManager->persist($categorie);
        $entityManager->flush();

        $idCategorie = $categorie->getId();

        try {
            $client->loginUser($user);

            $crawler = $client->request(
                'GET',
                '/categories/' . $idCategorie . '/modifier'
            );

            self::assertResponseIsSuccessful();

            self::assertSelectorTextContains(
                'h1',
                'Modifier une catégorie'
            );

            self::assertSame(
                $nomInitial,
                $crawler->filter('#categorie_nom')->attr('value')
            );

            self::assertSame(
                'Description initiale.',
                $crawler->filter('#categorie_description')->text()
            );

            $form = $crawler
                ->selectButton('Enregistrer les modifications')
                ->form();

            $form['categorie[nom]'] = $nomModifie;
            $form['categorie[description]'] = 'Description modifiée.';

            $client->submit($form);

            self::assertResponseRedirects('/categories/');

            $entityManager->clear();

            $categorieModifiee = $entityManager
                ->getRepository(Categorie::class)
                ->find($idCategorie);

            self::assertNotNull($categorieModifiee);
            self::assertSame($nomModifie, $categorieModifiee->getNom());
            self::assertSame(
                'Description modifiée.',
                $categorieModifiee->getDescription()
            );
        } finally {
            $entityManager->clear();

            $categorieASupprimer = $entityManager
                ->getRepository(Categorie::class)
                ->find($idCategorie);

            if ($categorieASupprimer !== null) {
                $entityManager->remove($categorieASupprimer);
            }

            $userASupprimer = $entityManager
                ->getRepository(User::class)
                ->findOneBy(['email' => $emailUser]);

            if ($userASupprimer !== null) {
                $entityManager->remove($userASupprimer);
            }

            $entityManager->flush();
        }
    }

    public function testSuppressionCategorieSansLivreAssocie(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(5));
        $emailUser = 'test-suppression-categorie-' . $suffixe . '@example.test';
        $nomCategorie = 'Categorie a supprimer ' . $suffixe;

        $user = new User();
        $user->setEmail($emailUser);
        $user->setPassword('mot-de-passe-test');
        $user->setNom('Test');
        $user->setPrenom('Suppression');
        $user->setRoles(['ROLE_USER']);

        $categorie = new Categorie();
        $categorie->setNom($nomCategorie);
        $categorie->setDescription('Catégorie temporaire.');

        $entityManager->persist($user);
        $entityManager->persist($categorie);
        $entityManager->flush();

        $idCategorie = $categorie->getId();

        try {
            $client->loginUser($user);

            $crawler = $client->request('GET', '/categories/');

            self::assertResponseIsSuccessful();

            $formulaire = $crawler->filter(
                sprintf('form[action="/categories/%d/supprimer"]', $idCategorie)
            );

            self::assertCount(1, $formulaire);

            $token = $formulaire->filter('input[name="_token"]')->attr('value');

            self::assertNotEmpty($token);

            $client->request(
                'POST',
                '/categories/' . $idCategorie . '/supprimer',
                ['_token' => $token]
            );

            self::assertResponseRedirects('/categories/');

            $entityManager->clear();

            $categorieSupprimee = $entityManager
                ->getRepository(Categorie::class)
                ->find($idCategorie);

            self::assertNull($categorieSupprimee);
        } finally {
            $entityManager->clear();

            $categorieASupprimer = $entityManager
                ->getRepository(Categorie::class)
                ->find($idCategorie);

            if ($categorieASupprimer !== null) {
                $entityManager->remove($categorieASupprimer);
            }

            $userASupprimer = $entityManager
                ->getRepository(User::class)
                ->findOneBy(['email' => $emailUser]);

            if ($userASupprimer !== null) {
                $entityManager->remove($userASupprimer);
            }

            $entityManager->flush();
        }
    }

    public function testSuppressionCategorieAvecJetonCsrfInvalideEstRefusee(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(5));
        $emailUser = 'test-csrf-categorie-' . $suffixe . '@example.test';
        $nomCategorie = 'Categorie csrf ' . $suffixe;

        $user = new User();
        $user->setEmail($emailUser);
        $user->setPassword('mot-de-passe-test');
        $user->setNom('Test');
        $user->setPrenom('CSRF');
        $user->setRoles(['ROLE_USER']);

        $categorie = new Categorie();
        $categorie->setNom($nomCategorie);
        $categorie->setDescription('Catégorie protégée.');

        $entityManager->persist($user);
        $entityManager->persist($categorie);
        $entityManager->flush();

        $idCategorie = $categorie->getId();

        try {
            $client->loginUser($user);

            $client->request(
                'POST',
                '/categories/' . $idCategorie . '/supprimer',
                ['_token' => 'jeton-csrf-invalide']
            );

            self::assertResponseRedirects('/categories/');

            $entityManager->clear();

            $categorieConservee = $entityManager
                ->getRepository(Categorie::class)
                ->find($idCategorie);

            self::assertNotNull($categorieConservee);
            self::assertSame($nomCategorie, $categorieConservee->getNom());
        } finally {
            $entityManager->clear();

            $categorieASupprimer = $entityManager
                ->getRepository(Categorie::class)
                ->find($idCategorie);

            if ($categorieASupprimer !== null) {
                $entityManager->remove($categorieASupprimer);
            }

            $userASupprimer = $entityManager
                ->getRepository(User::class)
                ->findOneBy(['email' => $emailUser]);

            if ($userASupprimer !== null) {
                $entityManager->remove($userASupprimer);
            }

            $entityManager->flush();
        }
    }

    public function testSuppressionCategorieAvecLivreAssocieEstRefusee(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(5));
        $emailUser = 'test-livre-categorie-' . $suffixe . '@example.test';
        $nomCategorie = 'Categorie protegee ' . $suffixe;
        $isbn = 'TEST-' . $suffixe;

        $user = new User();
        $user->setEmail($emailUser);
        $user->setPassword('mot-de-passe-test');
        $user->setNom('Test');
        $user->setPrenom('Categorie');
        $user->setRoles(['ROLE_USER']);

        $categorie = new Categorie();
        $categorie->setNom($nomCategorie);
        $categorie->setDescription('Catégorie contenant un livre.');

        $livre = new Livre();
        $livre->setTitre('Livre de test ' . $suffixe);
        $livre->setAuteur('Auteur de test');
        $livre->setIsbn($isbn);
        $livre->setAnneePublication(2025);
        $livre->setCategorie($categorie);

        $entityManager->persist($user);
        $entityManager->persist($categorie);
        $entityManager->persist($livre);
        $entityManager->flush();

        $idCategorie = $categorie->getId();
        $idLivre = $livre->getId();

        try {
            $client->loginUser($user);

            $crawler = $client->request('GET', '/categories/');

            self::assertResponseIsSuccessful();

            $formulaire = $crawler->filter(
                sprintf('form[action="/categories/%d/supprimer"]', $idCategorie)
            );

            self::assertCount(1, $formulaire);

            $token = $formulaire->filter('input[name="_token"]')->attr('value');

            self::assertNotEmpty($token);

            $client->request(
                'POST',
                '/categories/' . $idCategorie . '/supprimer',
                ['_token' => $token]
            );

            self::assertResponseRedirects('/categories/');

            $crawler = $client->followRedirect();

            self::assertResponseIsSuccessful();

            self::assertSelectorTextContains(
                '.alert-danger',
                'Impossible de supprimer cette catégorie : des livres y sont associés.'
            );

            $entityManager->clear();

            $categorieConservee = $entityManager
                ->getRepository(Categorie::class)
                ->find($idCategorie);

            $livreConserve = $entityManager
                ->getRepository(Livre::class)
                ->find($idLivre);

            self::assertNotNull($categorieConservee);
            self::assertNotNull($livreConserve);
            self::assertSame(
                $idCategorie,
                $livreConserve->getCategorie()->getId()
            );
        } finally {
            $entityManager->clear();

            $livreASupprimer = $entityManager
                ->getRepository(Livre::class)
                ->find($idLivre);

            if ($livreASupprimer !== null) {
                $entityManager->remove($livreASupprimer);
            }

            $categorieASupprimer = $entityManager
                ->getRepository(Categorie::class)
                ->find($idCategorie);

            if ($categorieASupprimer !== null) {
                $entityManager->remove($categorieASupprimer);
            }

            $userASupprimer = $entityManager
                ->getRepository(User::class)
                ->findOneBy(['email' => $emailUser]);

            if ($userASupprimer !== null) {
                $entityManager->remove($userASupprimer);
            }

            $entityManager->flush();
        }
    }
}
