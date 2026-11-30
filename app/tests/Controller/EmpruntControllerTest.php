<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Entity\Adherent;
use App\Entity\Categorie;
use App\Entity\Emprunt;
use App\Entity\Livre;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class EmpruntControllerTest extends WebTestCase
{
    public function testFormulaireCreationEmpruntEstAccessible(): void
    {
        $client = static::createClient();

        $entityManager = static::getContainer()
            ->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(6));
        $email = 'test_emprunt_' . $suffixe . '@bibliotheque.local';

        $user = new User();
        $user->setNom('Test');
        $user->setPrenom('Emprunt');
        $user->setEmail($email);
        $user->setPassword('motdepasse_test');
        $user->setRoles(['ROLE_USER']);

        $entityManager->persist($user);
        $entityManager->flush();

        try {
            $client->loginUser($user);

            $crawler = $client->request('GET', '/emprunts/nouveau');

            self::assertResponseIsSuccessful();

            self::assertSelectorTextContains('h1', 'Nouvel emprunt');

            self::assertSelectorExists(
                'select[name="emprunt[livre]"]'
            );

            self::assertSelectorExists(
                'select[name="emprunt[adherent]"]'
            );

            self::assertSelectorExists(
                'input[name="emprunt[dateRetourPrevue]"]'
            );

            self::assertSelectorExists(
                'button[name="emprunt[submit]"]'
            );

            self::assertSelectorTextContains(
                'button[name="emprunt[submit]"]',
                'Enregistrer l’emprunt'
            );

        } finally {
            $entityManager->clear();

            $userASupprimer = $entityManager
                ->getRepository(User::class)
                ->findOneBy(['email' => $email]);

            if ($userASupprimer !== null) {
                $entityManager->remove($userASupprimer);
                $entityManager->flush();
            }
        }
    }

    public function testCreationEmpruntEnregistreLesDonneesEnBase(): void
    {
        $client = static::createClient();

        $entityManager = static::getContainer()
            ->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(4));

        $email = 'test_emprunt_' . $suffixe . '@bibliotheque.local';

        // Création de l'utilisateur.
        $user = new User();
        $user
            ->setNom('Test')
            ->setPrenom('Emprunt')
            ->setEmail($email)
            ->setPassword('motdepasse_test')
            ->setRoles(['ROLE_USER']);

        // Création de la catégorie.
        $categorie = new Categorie();
        $categorie
            ->setNom('HTTP emprunt ' . $suffixe)
            ->setDescription('Catégorie de test HTTP.');

        // Création du livre.
        $livre = new Livre();
        $livre
            ->setTitre('Livre test HTTP ' . $suffixe)
            ->setAuteur('Auteur HTTP')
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
            ->setPrenom('Adherent HTTP')
            ->setEmail('adherent-' . $suffixe . '@example.test')
            ->setNumeroAdherent('HTTP-' . $suffixe)
            ->setDateInscription(new \DateTimeImmutable('today'));

        $entityManager->persist($user);
        $entityManager->persist($categorie);
        $entityManager->persist($livre);
        $entityManager->persist($adherent);
        $entityManager->flush();

        $userId = $user->getId();
        $categorieId = $categorie->getId();
        $livreId = $livre->getId();
        $adherentId = $adherent->getId();

        try {
            $client->loginUser($user);

            // Ouverture du formulaire.
            $crawler = $client->request('GET', '/emprunts/nouveau');

            self::assertResponseIsSuccessful();

            // Soumission du formulaire.
            $form = $crawler
                ->selectButton('Enregistrer l’emprunt')
                ->form();

            $dateRetourPrevue = new \DateTimeImmutable('+14 days');

            $client->submit($form, [
                'emprunt[livre]' => (string) $livreId,
                'emprunt[adherent]' => (string) $adherentId,
                'emprunt[dateRetourPrevue]' =>
                    $dateRetourPrevue->format('Y-m-d'),
            ]);

            // Vérification de la redirection.
            self::assertResponseRedirects('/emprunts/');

            $client->followRedirect();

            self::assertResponseIsSuccessful();

            self::assertSelectorTextContains(
                '.alert-success',
                'L’emprunt a été enregistré avec succès.'
            );

            // Recherche de l'emprunt réellement enregistré.
            $entityManager->clear();

            $livreRecharge = $entityManager
                ->getRepository(Livre::class)
                ->find($livreId);

            $empruntRecharge = $entityManager
                ->getRepository(Emprunt::class)
                ->findOneBy([
                    'livre' => $livreId,
                    'adherent' => $adherentId,
                ]);

            self::assertNotNull($empruntRecharge);

            self::assertSame(
                'Livre test HTTP ' . $suffixe,
                $empruntRecharge->getLivre()->getTitre()
            );

            self::assertSame(
                'adherent-' . $suffixe . '@example.test',
                $empruntRecharge->getAdherent()->getEmail()
            );

            self::assertSame(
                $dateRetourPrevue->format('Y-m-d'),
                $empruntRecharge->getDateRetourPrevue()->format('Y-m-d')
            );

            self::assertNull(
                $empruntRecharge->getDateRetourEffective()
            );

            // Vérification de l'indisponibilité du livre.
            self::assertTrue(
                $entityManager
                    ->getRepository(Emprunt::class)
                    ->hasEmpruntEnCoursPourLivre($livreRecharge)
            );

        } finally {
            // Nettoyage des données temporaires.
            $entityManager->clear();

            $emprunt = $entityManager
                ->getRepository(Emprunt::class)
                ->findOneBy([
                    'livre' => $livreId,
                    'adherent' => $adherentId,
                ]);

            if ($emprunt !== null) {
                $entityManager->remove($emprunt);
            }

            $adherentASupprimer = $entityManager
                ->getRepository(Adherent::class)
                ->find($adherentId);

            if ($adherentASupprimer !== null) {
                $entityManager->remove($adherentASupprimer);
            }

            $livreASupprimer = $entityManager
                ->getRepository(Livre::class)
                ->find($livreId);

            if ($livreASupprimer !== null) {
                $entityManager->remove($livreASupprimer);
            }

            $categorieASupprimer = $entityManager
                ->getRepository(Categorie::class)
                ->find($categorieId);

            if ($categorieASupprimer !== null) {
                $entityManager->remove($categorieASupprimer);
            }

            $userASupprimer = $entityManager
                ->getRepository(User::class)
                ->find($userId);

            if ($userASupprimer !== null) {
                $entityManager->remove($userASupprimer);
            }

            $entityManager->flush();
        }
    }

    public function testListeDesEmpruntsAfficheLesEmpruntsEnCours(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(5));

        $utilisateur = new User();
        $utilisateur
            ->setEmail('liste-emprunt-' . $suffixe . '@bibliotheque.local')
            ->setPassword('motdepasse-test')
            ->setNom('Test')
            ->setPrenom('Liste')
            ->setRoles(['ROLE_USER']);

        $categorie = new Categorie();
        $categorie->setNom('Catégorie liste emprunt ' . $suffixe);

        $livre = new Livre();
        $livre
            ->setTitre('Livre emprunt en cours ' . $suffixe)
            ->setAuteur('Auteur liste')
            ->setIsbn('LISTE-' . $suffixe)
            ->setAnneePublication(2020)
            ->setCategorie($categorie);

        $adherent = new Adherent();
        $adherent
            ->setNom('Martin')
            ->setPrenom('Sophie')
            ->setEmail('adherent-liste-' . $suffixe . '@bibliotheque.local')
            ->setNumeroAdherent('ADH-LISTE-' . $suffixe)
            ->setDateInscription(new \DateTimeImmutable('today'));

        $emprunt = new Emprunt();
        $emprunt
            ->setLivre($livre)
            ->setAdherent($adherent)
            ->setDateEmprunt(new \DateTimeImmutable('-2 days'))
            ->setDateRetourPrevue(new \DateTimeImmutable('+12 days'))
            ->setDateRetourEffective(null);

        $entityManager->persist($utilisateur);
        $entityManager->persist($categorie);
        $entityManager->persist($livre);
        $entityManager->persist($adherent);
        $entityManager->persist($emprunt);
        $entityManager->flush();

        $empruntId = $emprunt->getId();

        try {
            $client->loginUser($utilisateur);

            $client->request('GET', '/emprunts/');

            self::assertResponseIsSuccessful();

            self::assertSelectorTextContains(
                'h1',
                'Emprunts en cours'
            );

            self::assertSelectorTextContains(
                'tbody',
                $livre->getTitre()
            );

            self::assertSelectorTextContains(
                'tbody',
                'Martin'
            );

            self::assertSelectorTextContains(
                'tbody',
                'Sophie'
            );

            self::assertSelectorTextContains(
                'tbody',
                $adherent->getNumeroAdherent()
            );

            self::assertSelectorTextContains(
                'tbody',
                'En cours'
            );

            self::assertSelectorExists(
                'form[action="/emprunts/' . $empruntId . '/retour"]'
            );

            self::assertSelectorExists(
                'form input[name="_token"]'
            );

            self::assertSelectorTextContains(
                'tbody',
                'Enregistrer le retour'
            );
        } finally {
            $entityManager->clear();

            $empruntASupprimer = $entityManager
                ->getRepository(Emprunt::class)
                ->find($empruntId);

            if ($empruntASupprimer !== null) {
                $entityManager->remove($empruntASupprimer);
            }

            $adherentASupprimer = $entityManager
                ->getRepository(Adherent::class)
                ->findOneBy(['email' => 'adherent-liste-' . $suffixe . '@bibliotheque.local']);

            if ($adherentASupprimer !== null) {
                $entityManager->remove($adherentASupprimer);
            }

            $livreASupprimer = $entityManager
                ->getRepository(Livre::class)
                ->findOneBy(['isbn' => 'LISTE-' . $suffixe]);

            if ($livreASupprimer !== null) {
               $entityManager->remove($livreASupprimer);
            }

            $categorieASupprimer = $entityManager
                ->getRepository(Categorie::class)
                ->findOneBy(['nom' => 'Catégorie liste emprunt ' . $suffixe]);

            if ($categorieASupprimer !== null) {
                $entityManager->remove($categorieASupprimer);
            }

            $utilisateurASupprimer = $entityManager
                ->getRepository(User::class)
                ->findOneBy(['email' => 'liste-emprunt-' . $suffixe . '@bibliotheque.local']);

            if ($utilisateurASupprimer !== null) {
                $entityManager->remove($utilisateurASupprimer);
            }

            $entityManager->flush();
        }
    }

    public function testDetailEmpruntAfficheToutesLesInformations(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(5));

        $utilisateur = new User();
        $utilisateur
            ->setEmail('detail-emprunt-' . $suffixe . '@bibliotheque.local')
            ->setPassword('motdepasse-test')
            ->setNom('Test')
            ->setPrenom('Detail')
            ->setRoles(['ROLE_USER']);

        $categorie = new Categorie();
        $categorie->setNom('Catégorie détail emprunt ' . $suffixe);

        $livre = new Livre();
        $livre
            ->setTitre('Livre détail emprunt ' . $suffixe)
            ->setAuteur('Auteur détail')
            ->setIsbn('DETAIL-' . $suffixe)
            ->setAnneePublication(2021)
            ->setCategorie($categorie);

        $adherent = new Adherent();
        $adherent
            ->setNom('Durand')
            ->setPrenom('Claire')
            ->setEmail('adherent-detail-' . $suffixe . '@bibliotheque.local')
            ->setNumeroAdherent('ADH-DETAIL-' . $suffixe)
            ->setDateInscription(new \DateTimeImmutable('today'));

        $emprunt = new Emprunt();
        $emprunt
            ->setLivre($livre)
            ->setAdherent($adherent)
            ->setDateEmprunt(new \DateTimeImmutable('-2 days'))
            ->setDateRetourPrevue(new \DateTimeImmutable('+12 days'))
            ->setDateRetourEffective(null);

        $entityManager->persist($utilisateur);
        $entityManager->persist($categorie);
        $entityManager->persist($livre);
        $entityManager->persist($adherent);
        $entityManager->persist($emprunt);
        $entityManager->flush();

        $empruntId = $emprunt->getId();

        try {
            $client->loginUser($utilisateur);

            $client->request('GET', '/emprunts/' . $empruntId);

            self::assertResponseIsSuccessful();

            self::assertSelectorTextContains(
                'h1',
                "Détail de l'emprunt"
            );

            self::assertSelectorTextContains(
                '.card-header',
                'Emprunt n° ' . $empruntId
            );

            self::assertSelectorTextContains(
                'body',
                $livre->getTitre()
            );

            self::assertSelectorTextContains(
                'body',
                'Auteur détail'
            );

            self::assertSelectorTextContains(
                'body',
                $livre->getIsbn()
            );

            self::assertSelectorTextContains(
                'body',
                $categorie->getNom()
            );

            self::assertSelectorTextContains(
                'body',
                'Claire Durand'
            );

            self::assertSelectorTextContains(
                'body',
                $adherent->getNumeroAdherent()
            );

            self::assertSelectorTextContains(
                'body',
                $adherent->getEmail()
            );

            self::assertSelectorTextContains(
                'body',
                'Non retourné'
            );

            self::assertSelectorTextContains(
                '.badge',
                'En cours'
            );

            self::assertSelectorExists(
                'form[action="/emprunts/' . $empruntId . '/retour"]'
            );

            self::assertSelectorExists(
                'form input[name="_token"]'
            );

            self::assertSelectorTextContains(
                'form[action="/emprunts/' . $empruntId . '/retour"] button',
                'Enregistrer le retour'
            );

            self::assertSelectorExists(
                'a[href="/livres/' . $livre->getId() . '"]'
            );

            self::assertSelectorExists(
                'a[href="/adherents/' . $adherent->getId() . '"]'
            );

            self::assertSelectorTextContains(
                '.container > .d-flex a.btn-outline-secondary',
                'Retour aux emprunts'
            );
        } finally {
            $entityManager->clear();

            $empruntASupprimer = $entityManager
                ->getRepository(Emprunt::class)
                ->find($empruntId);

            if ($empruntASupprimer !== null) {
                $entityManager->remove($empruntASupprimer);
            }

            $adherentASupprimer = $entityManager
                ->getRepository(Adherent::class)
                ->findOneBy([
                    'email' => 'adherent-detail-' . $suffixe . '@bibliotheque.local',
                ]);

            if ($adherentASupprimer !== null) {
                $entityManager->remove($adherentASupprimer);
            }

            $livreASupprimer = $entityManager
                ->getRepository(Livre::class)
                ->findOneBy(['isbn' => 'DETAIL-' . $suffixe]);

            if ($livreASupprimer !== null) {
                $entityManager->remove($livreASupprimer);
            }

            $categorieASupprimer = $entityManager
                ->getRepository(Categorie::class)
                ->findOneBy([
                    'nom' => 'Catégorie détail emprunt ' . $suffixe,
                ]);

            if ($categorieASupprimer !== null) {
                $entityManager->remove($categorieASupprimer);
            }

            $utilisateurASupprimer = $entityManager
                ->getRepository(User::class)
                ->findOneBy([
                    'email' => 'detail-emprunt-' . $suffixe . '@bibliotheque.local',
                ]);

            if ($utilisateurASupprimer !== null) {
                $entityManager->remove($utilisateurASupprimer);
            }

            $entityManager->flush();
        }
    }

    public function testEnregistrementRetourViaHttp(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(5));

        $utilisateur = new User();
        $utilisateur
            ->setEmail('retour-http-' . $suffixe . '@bibliotheque.local')
            ->setPassword('motdepasse-test')
            ->setNom('Test')
            ->setPrenom('Retour')
            ->setRoles(['ROLE_USER']);

        $categorie = new Categorie();
        $categorie->setNom('Catégorie retour HTTP ' . $suffixe);

        $livre = new Livre();
        $livre
            ->setTitre('Livre retour HTTP ' . $suffixe)
            ->setAuteur('Auteur retour HTTP')
            ->setIsbn('RETHTTP-' . $suffixe)
            ->setAnneePublication(2022)
            ->setCategorie($categorie);

        $adherent = new Adherent();
        $adherent
            ->setNom('Bernard')
            ->setPrenom('Paul')
            ->setEmail('adherent-retour-http-' . $suffixe . '@bibliotheque.local')
            ->setNumeroAdherent('ADH-RETHTTP-' . $suffixe)
            ->setDateInscription(new \DateTimeImmutable('today'));

        $emprunt = new Emprunt();
        $emprunt
            ->setLivre($livre)
            ->setAdherent($adherent)
            ->setDateEmprunt(new \DateTimeImmutable('-2 days'))
            ->setDateRetourPrevue(new \DateTimeImmutable('+12 days'))
            ->setDateRetourEffective(null);

        $entityManager->persist($utilisateur);
        $entityManager->persist($categorie);
        $entityManager->persist($livre);
        $entityManager->persist($adherent);
        $entityManager->persist($emprunt);
        $entityManager->flush();

        $empruntId = $emprunt->getId();

        try {
            $client->loginUser($utilisateur);

            $crawler = $client->request(
                'GET',
                '/emprunts/' . $empruntId
            );

            self::assertResponseIsSuccessful();

            $formulaire = $crawler
                ->filter('form[action="/emprunts/' . $empruntId . '/retour"]')
                ->form();

            $client->submit($formulaire);

            self::assertResponseRedirects('/emprunts/');

            $client->followRedirect();

            self::assertResponseIsSuccessful();

            self::assertSelectorTextContains(
                '.alert-success',
                'Le retour du livre a été enregistré avec succès.'
            );

            $entityManager->clear();

            $empruntRecharge = $entityManager
                ->getRepository(Emprunt::class)
                ->find($empruntId);

            self::assertNotNull($empruntRecharge);
            self::assertNotNull($empruntRecharge->getDateRetourEffective());

            self::assertSame(
                (new \DateTimeImmutable('today'))->format('Y-m-d'),
                $empruntRecharge->getDateRetourEffective()->format('Y-m-d')
            );

            self::assertFalse(
                $entityManager
                    ->getRepository(Emprunt::class)
                    ->hasEmpruntEnCoursPourLivre($empruntRecharge->getLivre())
            );
        } finally {
            $entityManager->clear();

            $empruntASupprimer = $entityManager
                ->getRepository(Emprunt::class)
                ->find($empruntId);

            if ($empruntASupprimer !== null) {
                $entityManager->remove($empruntASupprimer);
            }

            $adherentASupprimer = $entityManager
                ->getRepository(Adherent::class)
                ->findOneBy([
                    'email' => 'adherent-retour-http-' . $suffixe . '@bibliotheque.local',
                ]);

            if ($adherentASupprimer !== null) {
                $entityManager->remove($adherentASupprimer);
            }

            $livreASupprimer = $entityManager
                ->getRepository(Livre::class)
                ->findOneBy(['isbn' => 'RETHTTP-' . $suffixe]);

            if ($livreASupprimer !== null) {
                $entityManager->remove($livreASupprimer);
            }

            $categorieASupprimer = $entityManager
                ->getRepository(Categorie::class)
                ->findOneBy([
                    'nom' => 'Catégorie retour HTTP ' . $suffixe,
                ]);

            if ($categorieASupprimer !== null) {
                $entityManager->remove($categorieASupprimer);
            }

            $utilisateurASupprimer = $entityManager
                ->getRepository(User::class)
                ->findOneBy([
                    'email' => 'retour-http-' . $suffixe . '@bibliotheque.local',
                ]);

            if ($utilisateurASupprimer !== null) {
                $entityManager->remove($utilisateurASupprimer);
            }

            $entityManager->flush();
        }
    }

    public function testHistoriqueAfficheLesEmpruntsDansLOrdreChronologique(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(5));

        $utilisateur = new User();
        $utilisateur
            ->setEmail('historique-' . $suffixe . '@bibliotheque.local')
            ->setPassword('motdepasse-test')
            ->setNom('Test')
            ->setPrenom('Historique')
            ->setRoles(['ROLE_USER']);

        $categorie = new Categorie();
        $categorie->setNom('Catégorie historique ' . $suffixe);

        $adherent = new Adherent();
        $adherent
            ->setNom('Durand')
            ->setPrenom('Marie')
            ->setEmail('adherent-historique-' . $suffixe . '@bibliotheque.local')
            ->setNumeroAdherent('ADH-HIST-' . $suffixe)
            ->setDateInscription(new \DateTimeImmutable('today'));

        $livreAncien = new Livre();
        $livreAncien
            ->setTitre('Livre ancien ' . $suffixe)
            ->setAuteur('Auteur ancien')
            ->setIsbn('HIST-A-' . $suffixe)
            ->setAnneePublication(2020)
            ->setCategorie($categorie);

        $livreRecent = new Livre();
        $livreRecent
            ->setTitre('Livre recent ' . $suffixe)
            ->setAuteur('Auteur recent')
            ->setIsbn('HIST-R-' . $suffixe)
            ->setAnneePublication(2023)
            ->setCategorie($categorie);

        $empruntAncien = new Emprunt();
        $empruntAncien
            ->setLivre($livreAncien)
            ->setAdherent($adherent)
            ->setDateEmprunt(new \DateTimeImmutable('-10 days'))
            ->setDateRetourPrevue(new \DateTimeImmutable('-3 days'))
            ->setDateRetourEffective(new \DateTimeImmutable('-4 days'));

        $empruntRecent = new Emprunt();
        $empruntRecent
            ->setLivre($livreRecent)
            ->setAdherent($adherent)
            ->setDateEmprunt(new \DateTimeImmutable('-2 days'))
            ->setDateRetourPrevue(new \DateTimeImmutable('+12 days'))
            ->setDateRetourEffective(null);

        $entityManager->persist($utilisateur);
        $entityManager->persist($categorie);
        $entityManager->persist($adherent);
        $entityManager->persist($livreAncien);
        $entityManager->persist($livreRecent);
        $entityManager->persist($empruntAncien);
        $entityManager->persist($empruntRecent);
        $entityManager->flush();

        try {
            $client->loginUser($utilisateur);

            $crawler = $client->request('GET', '/emprunts/historique');

            self::assertResponseIsSuccessful();

            self::assertSelectorTextContains(
                'h1',
                'Historique des emprunts'
            );

            self::assertSelectorTextContains(
                'body',
                'Livre ancien ' . $suffixe
            );

            self::assertSelectorTextContains(
                'body',
                'Livre recent ' . $suffixe
            );

            self::assertSelectorTextContains(
               'body',
               'Durand'
            );

            self::assertSelectorTextContains(
                'body',
                'ADH-HIST-' . $suffixe
            );

            self::assertSelectorTextContains(
                'body',
                'Terminé'
            );

            self::assertSelectorTextContains(
               'body',
               'En cours'
            );

            self::assertSelectorTextContains(
               'body',
               'Non retourné'
            );

            self::assertSelectorExists(
                'a[href="/emprunts/' . $empruntAncien->getId() . '"]'
            );

            self::assertSelectorExists(
                'a[href="/emprunts/' . $empruntRecent->getId() . '"]'
            );

            $lignes = $crawler
                ->filter('tbody tr')
                ->each(
                    static fn ($ligne) => $ligne->text()
                );

            $positionRecent = null;
            $positionAncien = null;

            foreach ($lignes as $position => $texte) {
                if (str_contains($texte, 'Livre recent ' . $suffixe)) {
                    $positionRecent = $position;
                }

                if (str_contains($texte, 'Livre ancien ' . $suffixe)) {
                    $positionAncien = $position;
                }
            }

            self::assertNotNull($positionRecent);
            self::assertNotNull($positionAncien);

            self::assertLessThan(
                $positionAncien,
                $positionRecent,
                'L’emprunt le plus récent doit apparaître avant le plus ancien.'
            );

            self::assertSelectorTextContains(
                'a.btn-outline-secondary',
                'Retour aux emprunts en cours'
            );
        } finally {
            $entityManager->clear();

            $empruntsASupprimer = $entityManager
                ->getRepository(Emprunt::class)
                ->findBy(['adherent' => $adherent]);

            foreach ($empruntsASupprimer as $empruntASupprimer) {
                $entityManager->remove($empruntASupprimer);
            }

            $adherentASupprimer = $entityManager
                ->getRepository(Adherent::class)
                ->findOneBy([
                    'email' => 'adherent-historique-' . $suffixe . '@bibliotheque.local',
                ]);

            if ($adherentASupprimer !== null) {
                $entityManager->remove($adherentASupprimer);
            }

            foreach (['HIST-A-', 'HIST-R-'] as $prefixe) {
                $livreASupprimer = $entityManager
                    ->getRepository(Livre::class)
                    ->findOneBy(['isbn' => $prefixe . $suffixe]);

                if ($livreASupprimer !== null) {
                    $entityManager->remove($livreASupprimer);
                }
            }

            $categorieASupprimer = $entityManager
                ->getRepository(Categorie::class)
                ->findOneBy([
                    'nom' => 'Catégorie historique ' . $suffixe,
                ]);

            if ($categorieASupprimer !== null) {
                $entityManager->remove($categorieASupprimer);
            }

            $utilisateurASupprimer = $entityManager
                ->getRepository(User::class)
                ->findOneBy([
                    'email' => 'historique-' . $suffixe . '@bibliotheque.local',
                ]);

            if ($utilisateurASupprimer !== null) {
                $entityManager->remove($utilisateurASupprimer);
            }

            $entityManager->flush();
        }
    }
}
