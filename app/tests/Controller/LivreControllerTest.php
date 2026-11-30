<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Entity\Categorie;
use App\Entity\Adherent;
use App\Entity\Emprunt;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class LivreControllerTest extends WebTestCase
{
    public function testFormulaireCreationLivreEstAccessible(): void
    {
        $client = static::createClient();

        $entityManager = static::getContainer()
            ->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(4));

        $utilisateur = new User();
        $utilisateur
            ->setEmail('test-livre-' . $suffixe . '@example.test')
            ->setNom('Test')
            ->setPrenom('Livre')
            ->setPassword('hash-fictif-non-utilise')
            ->setRoles([]);

        $entityManager->persist($utilisateur);
        $entityManager->flush();

        $client->loginUser($utilisateur);

        $client->request('GET', '/livres/nouveau');

        self::assertResponseIsSuccessful();

        self::assertSelectorTextContains('h1', 'Ajouter un livre');

        self::assertSelectorExists('input[name="livre[titre]"]');
        self::assertSelectorExists('input[name="livre[auteur]"]');
        self::assertSelectorExists('input[name="livre[isbn]"]');
        self::assertSelectorExists('input[name="livre[anneePublication]"]');
        self::assertSelectorExists('select[name="livre[categorie]"]');

        // Nettoyage du compte temporaire.
        $entityManager->clear();

        $utilisateurASupprimer = $entityManager
            ->getRepository(User::class)
            ->findOneBy(['email' => 'test-livre-' . $suffixe . '@example.test']);

        if ($utilisateurASupprimer !== null) {
            $entityManager->remove($utilisateurASupprimer);
            $entityManager->flush();
        }
    }

    public function testCreationLivreEnregistreLesDonneesEnBase(): void
    {
        $client = static::createClient();

        $entityManager = static::getContainer()
            ->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(4));

        $email = 'test-creation-livre-' . $suffixe . '@example.test';
        $nomCategorie = 'Categorie test ' . $suffixe;
        $isbn = 'TEST-' . strtoupper($suffixe);

        // Création de l'utilisateur temporaire.
        $utilisateur = new User();
        $utilisateur
            ->setEmail($email)
            ->setNom('Test')
            ->setPrenom('Livre')
            ->setPassword('hash-fictif-non-utilise')
            ->setRoles([]);

        // Création de la catégorie temporaire.
        $categorie = new Categorie();
        $categorie->setNom($nomCategorie);

        $entityManager->persist($utilisateur);
        $entityManager->persist($categorie);
        $entityManager->flush();

        try {
            $client->loginUser($utilisateur);

            // Affichage du formulaire.
            $crawler = $client->request('GET', '/livres/nouveau');

            self::assertResponseIsSuccessful();

            // Soumission du formulaire.
            $form = $crawler->selectButton('Enregistrer le livre')->form([
                'livre[titre]' => 'Livre de test',
                'livre[auteur]' => 'Auteur de test',
                'livre[isbn]' => $isbn,
                'livre[anneePublication]' => '2024',
                'livre[categorie]' => (string) $categorie->getId(),
            ]);

            $client->submit($form);

            // Vérification de la redirection.
            self::assertResponseRedirects('/livres/');

            // Vérification de l'enregistrement réel en base.
            $entityManager->clear();

            $livreEnregistre = $entityManager
                ->getRepository(\App\Entity\Livre::class)
                ->findOneBy(['isbn' => $isbn]);

            self::assertNotNull($livreEnregistre);
            self::assertSame('Livre de test', $livreEnregistre->getTitre());
            self::assertSame('Auteur de test', $livreEnregistre->getAuteur());
            self::assertSame(2024, $livreEnregistre->getAnneePublication());
            self::assertSame($nomCategorie, $livreEnregistre->getCategorie()->getNom());
        } finally {
            // Nettoyage des données temporaires.
            $entityManager->clear();

            $livre = $entityManager
                ->getRepository(\App\Entity\Livre::class)
                ->findOneBy(['isbn' => $isbn]);

            if ($livre !== null) {
                $entityManager->remove($livre);
            }

            $categorieASupprimer = $entityManager
                ->getRepository(Categorie::class)
                ->findOneBy(['nom' => $nomCategorie]);

            if ($categorieASupprimer !== null) {
                $entityManager->remove($categorieASupprimer);
            }

            $utilisateurASupprimer = $entityManager
                ->getRepository(User::class)
                ->findOneBy(['email' => $email]);

            if ($utilisateurASupprimer !== null) {
                $entityManager->remove($utilisateurASupprimer);
            }

            $entityManager->flush();
        }
    }

    public function testListeDesLivresAfficheLeCatalogue(): void
    {
        $client = static::createClient();

        $entityManager = static::getContainer()
            ->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(4));

        $email = 'test-liste-livre-' . $suffixe . '@example.test';
        $nomCategorie = 'Categorie liste ' . $suffixe;
        $isbn = 'LISTE-' . strtoupper($suffixe);

        $utilisateur = new User();
        $utilisateur
            ->setEmail($email)
            ->setNom('Test')
            ->setPrenom('Liste')
            ->setPassword('hash-fictif-non-utilise')
            ->setRoles([]);

        $categorie = new Categorie();
        $categorie->setNom($nomCategorie);

        $livre = new \App\Entity\Livre();
        $livre
            ->setTitre('Livre catalogue test')
            ->setAuteur('Auteur catalogue')
            ->setIsbn($isbn)
            ->setAnneePublication(2024)
            ->setCategorie($categorie);

        $entityManager->persist($utilisateur);
        $entityManager->persist($categorie);
        $entityManager->persist($livre);
        $entityManager->flush();

        try {
            $client->loginUser($utilisateur);

            $client->request('GET', '/livres/');

            self::assertResponseIsSuccessful();

            self::assertSelectorTextContains(
                'h1',
                'Catalogue des livres'
            );

            self::assertSelectorExists('input[name="recherche"]');
            self::assertSelectorExists('select[name="categorie"]');

            self::assertSelectorTextContains(
                'tbody',
                'Livre catalogue test'
            );

            self::assertSelectorTextContains(
                'tbody',
                'Auteur catalogue'
            );

            self::assertSelectorTextContains(
                'tbody',
                $isbn
            );

            self::assertSelectorTextContains(
                'tbody',
                $nomCategorie
            );

            $nombreLivres = (int) trim(
                $client->getCrawler()
                    ->filter('.text-muted strong')
                    ->text()
            );

            self::assertGreaterThanOrEqual(1, $nombreLivres);
        } finally {
            $entityManager->clear();

            $livreASupprimer = $entityManager
                ->getRepository(\App\Entity\Livre::class)
                ->findOneBy(['isbn' => $isbn]);

            if ($livreASupprimer !== null) {
                $entityManager->remove($livreASupprimer);
            }

            $categorieASupprimer = $entityManager
                ->getRepository(Categorie::class)
                ->findOneBy(['nom' => $nomCategorie]);

            if ($categorieASupprimer !== null) {
                $entityManager->remove($categorieASupprimer);
            }

            $utilisateurASupprimer = $entityManager
                ->getRepository(User::class)
                ->findOneBy(['email' => $email]);

            if ($utilisateurASupprimer !== null) {
                $entityManager->remove($utilisateurASupprimer);
            }

            $entityManager->flush();
        }
    }

    public function testRechercheEtFiltrageDesLivres(): void
    {
        $client = static::createClient();

        $entityManager = static::getContainer()
            ->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(4));

        $email = 'test-recherche-' . $suffixe . '@example.test';

        $categorieRoman = new Categorie();
        $categorieRoman->setNom('Roman ' . $suffixe);

        $categorieHistoire = new Categorie();
        $categorieHistoire->setNom('Histoire ' . $suffixe);

        $livreRoman = new \App\Entity\Livre();
        $livreRoman
            ->setTitre('Roman Aventure ' . $suffixe)
            ->setAuteur('Auteur Commun')
            ->setIsbn('ROM-' . strtoupper($suffixe))
            ->setAnneePublication(2024)
            ->setCategorie($categorieRoman);

        $livreHistoire = new \App\Entity\Livre();
        $livreHistoire
            ->setTitre('Histoire Ancienne ' . $suffixe)
            ->setAuteur('Auteur Histoire')
            ->setIsbn('HIS-' . strtoupper($suffixe))
            ->setAnneePublication(2023)
            ->setCategorie($categorieHistoire);

        $utilisateur = new User();
        $utilisateur
            ->setEmail($email)
            ->setNom('Test')
            ->setPrenom('Recherche')
            ->setPassword('hash-fictif-non-utilise')
            ->setRoles([]);

        $entityManager->persist($utilisateur);
        $entityManager->persist($categorieRoman);
        $entityManager->persist($categorieHistoire);
        $entityManager->persist($livreRoman);
        $entityManager->persist($livreHistoire);
        $entityManager->flush();

        try {
            $client->loginUser($utilisateur);

            // Recherche par titre.
            $client->request('GET', '/livres/', [
                'recherche' => 'Roman Aventure ' . $suffixe,
            ]);

            self::assertResponseIsSuccessful();
            self::assertSelectorTextContains('tbody', 'Roman Aventure ' . $suffixe);
            self::assertSelectorTextNotContains('tbody', 'Histoire Ancienne ' . $suffixe);

            // Recherche par auteur.
            $client->request('GET', '/livres/', [
                'recherche' => 'Auteur Histoire',
            ]);

            self::assertResponseIsSuccessful();
            self::assertSelectorTextContains('tbody', 'Histoire Ancienne ' . $suffixe);
            self::assertSelectorTextNotContains('tbody', 'Roman Aventure ' . $suffixe);

            // Filtrage par catégorie.
            $client->request('GET', '/livres/', [
                'categorie' => $categorieRoman->getId(),
            ]);

            self::assertResponseIsSuccessful();
            self::assertSelectorTextContains('tbody', 'Roman Aventure ' . $suffixe);
            self::assertSelectorTextNotContains('tbody', 'Histoire Ancienne ' . $suffixe);

            // Recherche combinée avec le filtre catégorie.
            $client->request('GET', '/livres/', [
                'recherche' => 'Auteur Commun',
                'categorie' => $categorieRoman->getId(),
            ]);

            self::assertResponseIsSuccessful();
            self::assertSelectorTextContains('tbody', 'Roman Aventure ' . $suffixe);
            self::assertSelectorTextNotContains('tbody', 'Histoire Ancienne ' . $suffixe);
        } finally {
            $entityManager->clear();

            foreach ([
                ['isbn' => 'ROM-' . strtoupper($suffixe)],
                ['isbn' => 'HIS-' . strtoupper($suffixe)],
            ] as $criteria) {
                $livre = $entityManager
                    ->getRepository(\App\Entity\Livre::class)
                    ->findOneBy($criteria);

                if ($livre !== null) {
                    $entityManager->remove($livre);
                }
            }

            foreach ([
                'Roman ' . $suffixe,
                'Histoire ' . $suffixe,
            ] as $nomCategorie) {
                $categorie = $entityManager
                    ->getRepository(Categorie::class)
                    ->findOneBy(['nom' => $nomCategorie]);

                if ($categorie !== null) {
                    $entityManager->remove($categorie);
                }
            }

            $utilisateurASupprimer = $entityManager
                ->getRepository(User::class)
                ->findOneBy(['email' => $email]);

            if ($utilisateurASupprimer !== null) {
                $entityManager->remove($utilisateurASupprimer);
            }

            $entityManager->flush();
        }
    }

    public function testDetailLivreAfficheToutesLesInformations(): void
    {
        $client = static::createClient();

        $entityManager = static::getContainer()
            ->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(4));

        $email = 'test-detail-livre-' . $suffixe . '@example.test';
        $nomCategorie = 'Categorie detail ' . $suffixe;
        $isbn = 'DETAIL-' . strtoupper($suffixe);

        $utilisateur = new User();
        $utilisateur
            ->setEmail($email)
            ->setNom('Test')
            ->setPrenom('Detail')
            ->setPassword('hash-fictif-non-utilise')
            ->setRoles([]);

        $categorie = new Categorie();
        $categorie->setNom($nomCategorie);

        $livre = new \App\Entity\Livre();
        $livre
            ->setTitre('Livre détail test')
            ->setAuteur('Auteur détail')
            ->setIsbn($isbn)
            ->setAnneePublication(2024)
            ->setCategorie($categorie);

        $entityManager->persist($utilisateur);
        $entityManager->persist($categorie);
        $entityManager->persist($livre);
        $entityManager->flush();

        $livreId = $livre->getId();

        try {
            $client->loginUser($utilisateur);

            $client->request('GET', '/livres/' . $livreId);

            self::assertResponseIsSuccessful();

            self::assertSelectorTextContains('h1', 'Détail du livre');
            self::assertSelectorTextContains('h4', 'Livre détail test');

            self::assertSelectorTextContains('body', 'Auteur détail');
            self::assertSelectorTextContains('body', $isbn);
            self::assertSelectorTextContains('body', '2024');
            self::assertSelectorTextContains('body', $nomCategorie);

            self::assertSelectorTextContains('body', 'Disponible');

            self::assertSelectorTextContains(
                'body',
                'Aucun emprunt enregistré pour ce livre.'
            );

            self::assertSelectorExists(
                'a[href="/livres/' . $livreId . '/modifier"]'
            );

            self::assertSelectorExists(
                'a[href="/livres/"]'
            );
        } finally {
            $entityManager->clear();

            $livreASupprimer = $entityManager
                ->getRepository(\App\Entity\Livre::class)
                ->findOneBy(['isbn' => $isbn]);

            if ($livreASupprimer !== null) {
                $entityManager->remove($livreASupprimer);
            }

            $categorieASupprimer = $entityManager
                ->getRepository(Categorie::class)
                ->findOneBy(['nom' => $nomCategorie]);

            if ($categorieASupprimer !== null) {
                $entityManager->remove($categorieASupprimer);
            }

            $utilisateurASupprimer = $entityManager
                ->getRepository(User::class)
                ->findOneBy(['email' => $email]);

            if ($utilisateurASupprimer !== null) {
                $entityManager->remove($utilisateurASupprimer);
            }

            $entityManager->flush();
        }
    }

    public function testModificationLivreEnregistreLesModificationsEnBase(): void
    {
        $client = static::createClient();

        $entityManager = static::getContainer()
            ->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(4));

        $email = 'test-modification-' . $suffixe . '@example.test';
        $nomCategorie = 'Categorie modification ' . $suffixe;
        $isbn = 'MODIF-' . strtoupper($suffixe);

        $utilisateur = new User();
        $utilisateur
            ->setEmail($email)
            ->setNom('Test')
            ->setPrenom('Modification')
            ->setPassword('hash-fictif-non-utilise')
            ->setRoles([]);

        $categorie = new Categorie();
        $categorie->setNom($nomCategorie);

        $livre = new \App\Entity\Livre();
        $livre
            ->setTitre('Ancien titre')
            ->setAuteur('Ancien auteur')
            ->setIsbn($isbn)
            ->setAnneePublication(2020)
            ->setCategorie($categorie);

        $entityManager->persist($utilisateur);
        $entityManager->persist($categorie);
        $entityManager->persist($livre);
        $entityManager->flush();

        $livreId = $livre->getId();

        try {
            $client->loginUser($utilisateur);

            // Affichage du formulaire de modification.
            $crawler = $client->request(
                'GET',
                '/livres/' . $livreId . '/modifier'
            );

            self::assertResponseIsSuccessful();

            self::assertSelectorTextContains(
                'h1',
                'Modifier un livre'
            );

            // Vérification des valeurs initiales.
            self::assertSame(
                'Ancien titre',
                $crawler->filter('input[name="livre[titre]"]')->attr('value')
            );

            // Modification du livre.
            $form = $crawler
                ->selectButton('Enregistrer les modifications')
                ->form([
                    'livre[titre]' => 'Nouveau titre',
                    'livre[auteur]' => 'Nouvel auteur',
                    'livre[isbn]' => $isbn,
                    'livre[anneePublication]' => '2025',
                    'livre[categorie]' => (string) $categorie->getId(),
                ]);

            $client->submit($form);

            self::assertResponseRedirects('/livres/');

            // Vérification de la persistance réelle.
            $entityManager->clear();

            $livreModifie = $entityManager
                ->getRepository(\App\Entity\Livre::class)
                ->findOneBy(['isbn' => $isbn]);

            self::assertNotNull($livreModifie);
            self::assertSame('Nouveau titre', $livreModifie->getTitre());
            self::assertSame('Nouvel auteur', $livreModifie->getAuteur());
            self::assertSame(2025, $livreModifie->getAnneePublication());
            self::assertSame($isbn, $livreModifie->getIsbn());
            self::assertSame(
                $nomCategorie,
                $livreModifie->getCategorie()->getNom()
            );
        } finally {
            $entityManager->clear();

            $livreASupprimer = $entityManager
                ->getRepository(\App\Entity\Livre::class)
                ->findOneBy(['isbn' => $isbn]);

            if ($livreASupprimer !== null) {
                $entityManager->remove($livreASupprimer);
            }

            $categorieASupprimer = $entityManager
                ->getRepository(Categorie::class)
                ->findOneBy(['nom' => $nomCategorie]);

            if ($categorieASupprimer !== null) {
                $entityManager->remove($categorieASupprimer);
            }

            $utilisateurASupprimer = $entityManager
                ->getRepository(User::class)
                ->findOneBy(['email' => $email]);

            if ($utilisateurASupprimer !== null) {
                $entityManager->remove($utilisateurASupprimer);
            }

            $entityManager->flush();
        }
    }

    public function testSuppressionLivreSansHistorique(): void
    {
        $client = static::createClient();

        $entityManager = static::getContainer()
            ->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(4));

        $email = 'test-suppression-' . $suffixe . '@example.test';
        $nomCategorie = 'Categorie suppression ' . $suffixe;
        $isbn = 'SUPPR-' . strtoupper($suffixe);

        $utilisateur = new User();
        $utilisateur
            ->setEmail($email)
            ->setNom('Test')
            ->setPrenom('Suppression')
            ->setPassword('hash-fictif-non-utilise')
            ->setRoles([]);

        $categorie = new Categorie();
        $categorie->setNom($nomCategorie);

        $livre = new \App\Entity\Livre();
        $livre
            ->setTitre('Livre à supprimer')
            ->setAuteur('Auteur test')
            ->setIsbn($isbn)
            ->setAnneePublication(2024)
            ->setCategorie($categorie);

        $entityManager->persist($utilisateur);
        $entityManager->persist($categorie);
        $entityManager->persist($livre);
        $entityManager->flush();

        $livreId = $livre->getId();

        try {
            $client->loginUser($utilisateur);

            $crawler = $client->request('GET', '/livres/');

            self::assertResponseIsSuccessful();

            $formulaire = $crawler
                ->filter('form[action="/livres/' . $livreId . '/supprimer"]')
                ->form();

            $client->submit($formulaire);

            self::assertResponseRedirects('/livres/');

            $entityManager->clear();

            $livreSupprime = $entityManager
                ->getRepository(\App\Entity\Livre::class)
                ->findOneBy(['isbn' => $isbn]);

            self::assertNull($livreSupprime);
        } finally {
            $entityManager->clear();

            $livreASupprimer = $entityManager
                ->getRepository(\App\Entity\Livre::class)
                ->findOneBy(['isbn' => $isbn]);

            if ($livreASupprimer !== null) {
                $entityManager->remove($livreASupprimer);
            }

            $categorieASupprimer = $entityManager
                ->getRepository(Categorie::class)
                ->findOneBy(['nom' => $nomCategorie]);

            if ($categorieASupprimer !== null) {
                $entityManager->remove($categorieASupprimer);
            }

            $utilisateurASupprimer = $entityManager
                ->getRepository(User::class)
                ->findOneBy(['email' => $email]);

            if ($utilisateurASupprimer !== null) {
                $entityManager->remove($utilisateurASupprimer);
            }

            $entityManager->flush();
        }
    }

    public function testSuppressionLivreAvecJetonCsrfInvalideEstRefusee(): void
    {
        $client = static::createClient();

        $entityManager = static::getContainer()
            ->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(4));

        $email = 'test-csrf-livre-' . $suffixe . '@example.test';
        $nomCategorie = 'Categorie csrf ' . $suffixe;
        $isbn = 'CSRF-' . strtoupper($suffixe);

        $utilisateur = new User();
        $utilisateur
            ->setEmail($email)
            ->setNom('Test')
            ->setPrenom('CSRF')
            ->setPassword('hash-fictif-non-utilise')
            ->setRoles([]);

        $categorie = new Categorie();
        $categorie->setNom($nomCategorie);

        $livre = new \App\Entity\Livre();
        $livre
            ->setTitre('Livre protégé')
            ->setAuteur('Auteur test')
            ->setIsbn($isbn)
            ->setAnneePublication(2024)
            ->setCategorie($categorie);

        $entityManager->persist($utilisateur);
        $entityManager->persist($categorie);
        $entityManager->persist($livre);
        $entityManager->flush();

        $livreId = $livre->getId();

        try {
            $client->loginUser($utilisateur);

            $client->request(
                'POST',
                '/livres/' . $livreId . '/supprimer',
                ['_token' => 'jeton-invalide']
            );

            self::assertResponseStatusCodeSame(403);

            $entityManager->clear();

            $livreConserve = $entityManager
                ->getRepository(\App\Entity\Livre::class)
                ->findOneBy(['isbn' => $isbn]);

            self::assertNotNull($livreConserve);
            self::assertSame('Livre protégé', $livreConserve->getTitre());
        } finally {
            $entityManager->clear();

            $livreASupprimer = $entityManager
                ->getRepository(\App\Entity\Livre::class)
                ->findOneBy(['isbn' => $isbn]);

            if ($livreASupprimer !== null) {
                $entityManager->remove($livreASupprimer);
            }

            $categorieASupprimer = $entityManager
                ->getRepository(Categorie::class)
                ->findOneBy(['nom' => $nomCategorie]);

            if ($categorieASupprimer !== null) {
                $entityManager->remove($categorieASupprimer);
            }

            $utilisateurASupprimer = $entityManager
                ->getRepository(User::class)
                ->findOneBy(['email' => $email]);

            if ($utilisateurASupprimer !== null) {
                $entityManager->remove($utilisateurASupprimer);
            }

            $entityManager->flush();
        }
    }

    public function testSuppressionLivreAvecHistoriqueEmpruntEstRefusee(): void
    {
        $client = static::createClient();

        $entityManager = static::getContainer()
            ->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(4));

        $email = 'test-historique-' . $suffixe . '@example.test';
        $nomCategorie = 'Categorie historique ' . $suffixe;
        $isbn = 'HIST-' . strtoupper($suffixe);
        $emailAdherent = 'adherent-' . $suffixe . '@example.test';
        $numeroAdherent = 'ADH-' . strtoupper($suffixe);

        $utilisateur = new User();
        $utilisateur
            ->setEmail($email)
            ->setNom('Test')
            ->setPrenom('Historique')
            ->setPassword('hash-fictif-non-utilise')
            ->setRoles([]);

        $categorie = new Categorie();
        $categorie->setNom($nomCategorie);

        $livre = new \App\Entity\Livre();
        $livre
            ->setTitre('Livre avec historique')
            ->setAuteur('Auteur historique')
            ->setIsbn($isbn)
            ->setAnneePublication(2024)
            ->setCategorie($categorie);

        $adherent = new Adherent();
        $adherent
            ->setNom('Adherent test')
            ->setPrenom('Historique')
            ->setEmail($emailAdherent)
            ->setNumeroAdherent($numeroAdherent)
            ->setDateInscription(new \DateTimeImmutable('today'));

        $emprunt = new Emprunt();
        $emprunt
            ->setLivre($livre)
            ->setAdherent($adherent)
            ->setDateEmprunt(new \DateTimeImmutable('-10 days'))
            ->setDateRetourPrevue(new \DateTimeImmutable('-3 days'))
            ->setDateRetourEffective(new \DateTimeImmutable('-2 days'));

        $entityManager->persist($utilisateur);
        $entityManager->persist($categorie);
        $entityManager->persist($livre);
        $entityManager->persist($adherent);
        $entityManager->persist($emprunt);
        $entityManager->flush();

        $livreId = $livre->getId();

        try {
            $client->loginUser($utilisateur);

            $crawler = $client->request('GET', '/livres/');

            self::assertResponseIsSuccessful();

            $formulaire = $crawler
                ->filter('form[action="/livres/' . $livreId . '/supprimer"]')
                ->form();

            $client->submit($formulaire);

            self::assertResponseRedirects('/livres/');

            $crawler = $client->followRedirect();

            self::assertResponseIsSuccessful();

            self::assertSelectorTextContains(
                '.alert-danger',
                'Impossible de supprimer ce livre : il possède un historique d’emprunts.'
            );

            $entityManager->clear();

            $livreConserve = $entityManager
                ->getRepository(\App\Entity\Livre::class)
                ->findOneBy(['isbn' => $isbn]);

            self::assertNotNull($livreConserve);
            self::assertSame('Livre avec historique', $livreConserve->getTitre());
        } finally {
            $entityManager->clear();

            $empruntASupprimer = $entityManager
                ->getRepository(Emprunt::class)
                ->findOneBy([
                    'livre' => $livreId,
                ]);

            if ($empruntASupprimer !== null) {
                $entityManager->remove($empruntASupprimer);
            }

            $livreASupprimer = $entityManager
                ->getRepository(\App\Entity\Livre::class)
                ->findOneBy(['isbn' => $isbn]);

            if ($livreASupprimer !== null) {
                $entityManager->remove($livreASupprimer);
            }

            $adherentASupprimer = $entityManager
                ->getRepository(Adherent::class)
                ->findOneBy(['email' => $emailAdherent]);

            if ($adherentASupprimer !== null) {
                $entityManager->remove($adherentASupprimer);
            }

            $categorieASupprimer = $entityManager
                ->getRepository(Categorie::class)
                ->findOneBy(['nom' => $nomCategorie]);

            if ($categorieASupprimer !== null) {
                $entityManager->remove($categorieASupprimer);
            }

            $utilisateurASupprimer = $entityManager
                ->getRepository(User::class)
                ->findOneBy(['email' => $email]);

            if ($utilisateurASupprimer !== null) {
                $entityManager->remove($utilisateurASupprimer);
            }

            $entityManager->flush();
        }
    }
}
