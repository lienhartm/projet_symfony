<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Entity\Adherent;
use App\Entity\Livre;
use App\Entity\Categorie;
use App\Entity\Emprunt;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AdherentControllerTest extends WebTestCase
{
    public function testFormulaireCreationAdherentEstAccessible(): void
    {
        $client = static::createClient();

        $entityManager = static::getContainer()
            ->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(4));

        $email = 'test-adherent-' . $suffixe . '@example.test';

        $utilisateur = new User();
        $utilisateur
            ->setEmail($email)
            ->setNom('Test')
            ->setPrenom('Adherent')
            ->setPassword('hash-fictif-non-utilise')
            ->setRoles([]);

        $entityManager->persist($utilisateur);
        $entityManager->flush();

        try {
            $client->loginUser($utilisateur);

            $client->request('GET', '/adherents/nouveau');

            self::assertResponseIsSuccessful();

            self::assertSelectorTextContains(
                'h1',
                'Ajouter un adhérent'
            );

            self::assertSelectorExists(
                'input[name="adherent[nom]"]'
            );

            self::assertSelectorExists(
                'input[name="adherent[prenom]"]'
            );

            self::assertSelectorExists(
                'input[name="adherent[email]"]'
            );

            self::assertSelectorExists(
                'input[name="adherent[numeroAdherent]"]'
            );

            self::assertSelectorExists(
                'input[name="adherent[dateInscription]"]'
            );

            self::assertSelectorExists(
                'button[name="adherent[submit]"]'
            );
        } finally {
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

    public function testCreationAdherentEnregistreLesDonneesEnBase(): void
    {
        $client = static::createClient();

        $entityManager = static::getContainer()
            ->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(4));

        $emailUtilisateur = 'test-creation-adherent-' . $suffixe . '@example.test';
        $emailAdherent = 'adherent-' . $suffixe . '@example.test';
        $numeroAdherent = 'ADH-' . strtoupper($suffixe);

        $utilisateur = new User();
        $utilisateur
            ->setEmail($emailUtilisateur)
            ->setNom('Test')
            ->setPrenom('Adherent')
            ->setPassword('hash-fictif-non-utilise')
            ->setRoles([]);

        $entityManager->persist($utilisateur);
        $entityManager->flush();

        try {
            $client->loginUser($utilisateur);

            $crawler = $client->request('GET', '/adherents/nouveau');

            self::assertResponseIsSuccessful();

            $form = $crawler->selectButton('Enregistrer l’adhérent')->form([
                'adherent[nom]' => 'Dupont',
                'adherent[prenom]' => 'Jean',
                'adherent[email]' => $emailAdherent,
                'adherent[numeroAdherent]' => $numeroAdherent,
                'adherent[dateInscription]' => (new \DateTimeImmutable())->format('Y-m-d'),
            ]);

            $client->submit($form);

            self::assertResponseRedirects('/adherents/');

            $entityManager->clear();

            $adherentEnregistre = $entityManager
                ->getRepository(Adherent::class)
                ->findOneBy(['email' => $emailAdherent]);

            self::assertNotNull($adherentEnregistre);
            self::assertSame('Dupont', $adherentEnregistre->getNom());
            self::assertSame('Jean', $adherentEnregistre->getPrenom());
            self::assertSame($numeroAdherent, $adherentEnregistre->getNumeroAdherent());
            self::assertSame(
                (new \DateTimeImmutable())->format('Y-m-d'),
                $adherentEnregistre->getDateInscription()->format('Y-m-d')
            );
        } finally {
            $entityManager->clear();

            $adherent = $entityManager
                ->getRepository(Adherent::class)
                ->findOneBy(['email' => $emailAdherent]);

            if ($adherent !== null) {
                $entityManager->remove($adherent);
            }

            $utilisateurASupprimer = $entityManager
                ->getRepository(User::class)
                ->findOneBy(['email' => $emailUtilisateur]);

            if ($utilisateurASupprimer !== null) {
                $entityManager->remove($utilisateurASupprimer);
            }

            $entityManager->flush();
        }
    }

    public function testListeDesAdherentsAfficheLesAdherents(): void
    {
        $client = static::createClient();

        $entityManager = static::getContainer()
            ->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(4));

        $emailUtilisateur = 'test-liste-adherent-' . $suffixe . '@example.test';
        $emailAdherent = 'liste-' . $suffixe . '@example.test';
        $numeroAdherent = 'LISTE-' . strtoupper($suffixe);

        $utilisateur = new User();
        $utilisateur
            ->setEmail($emailUtilisateur)
            ->setNom('Test')
            ->setPrenom('Liste')
            ->setPassword('hash-fictif-non-utilise')
            ->setRoles([]);

        $adherent = new Adherent();
        $adherent
            ->setNom('Martin')
            ->setPrenom('Sophie')
            ->setEmail($emailAdherent)
            ->setNumeroAdherent($numeroAdherent)
            ->setDateInscription(new \DateTimeImmutable('2026-01-15'));

        $entityManager->persist($utilisateur);
        $entityManager->persist($adherent);
        $entityManager->flush();

        try {
            $client->loginUser($utilisateur);

            $client->request('GET', '/adherents/');

            self::assertResponseIsSuccessful();

            self::assertSelectorTextContains(
                'h1',
                'Gestion des adhérents'
            );

            self::assertSelectorExists('input[name="recherche"]');

            self::assertSelectorTextContains('body', $numeroAdherent);
            self::assertSelectorTextContains('body', 'Martin');
            self::assertSelectorTextContains('body', 'Sophie');
            self::assertSelectorTextContains('body', $emailAdherent);
            self::assertSelectorTextContains('body', '15/01/2026');

            self::assertSelectorTextContains(
                '.card-header',
                'adhérent(s) trouvé(s)'
            );

            self::assertSelectorExists(
                'a[href="/adherents/' . $adherent->getId() . '"]'
            );
        } finally {
            $entityManager->clear();

            $adherentASupprimer = $entityManager
                ->getRepository(Adherent::class)
                ->findOneBy(['email' => $emailAdherent]);

            if ($adherentASupprimer !== null) {
                $entityManager->remove($adherentASupprimer);
            }

            $utilisateurASupprimer = $entityManager
                ->getRepository(User::class)
                ->findOneBy(['email' => $emailUtilisateur]);

            if ($utilisateurASupprimer !== null) {
                $entityManager->remove($utilisateurASupprimer);
            }

            $entityManager->flush();
        }
    }

    public function testRechercheAdherentsSurTousLesChamps(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->clear();

        $suffixe = bin2hex(random_bytes(5));

        $emailUser = 'test-recherche-' . $suffixe . '@example.test';

        $user = new User();
        $user->setEmail($emailUser);
        $user->setPassword('mot-de-passe-test');
        $user->setNom('Test');
        $user->setPrenom('Recherche');
        $user->setRoles(['ROLE_USER']);

        $adherent = new Adherent();
        $adherent->setNom('RechercheNom' . $suffixe);
        $adherent->setPrenom('RecherchePrenom' . $suffixe);
        $adherent->setEmail('recherche-' . $suffixe . '@example.test');
        $adherent->setNumeroAdherent('RECH-' . strtoupper($suffixe));
        $adherent->setDateInscription(new \DateTimeImmutable('2026-01-15'));

        self::assertSame('RechercheNom' . $suffixe, $adherent->getNom());
        self::assertSame('RecherchePrenom' . $suffixe, $adherent->getPrenom());
        self::assertNotNull($adherent->getEmail());

        $entityManager->persist($user);
        $entityManager->persist($adherent);
        $entityManager->flush();

        try {
            $client->loginUser($user);

            $criteres = [
                $adherent->getNom(),
                $adherent->getPrenom(),
                $adherent->getEmail(),
                $adherent->getNumeroAdherent(),
            ];

            foreach ($criteres as $critere) {
                $crawler = $client->request(
                    'GET',
                    '/adherents/?recherche=' . urlencode($critere)
                );

                self::assertResponseIsSuccessful();
                self::assertSelectorTextContains(
                    'body',
                    $adherent->getNom()
                );
            }

            $client->request(
                'GET',
                '/adherents/?recherche=ADHERENT_INEXISTANT_' . $suffixe
            );

            self::assertResponseIsSuccessful();
            self::assertSelectorTextContains(
                'body',
                'Aucun adhérent trouvé.'
            );
        } finally {
            $entityManager->clear();

            $adherentASupprimer = $entityManager
                ->getRepository(Adherent::class)
                ->findOneBy(['email' => 'recherche-' . $suffixe . '@example.test']);

            $userASupprimer = $entityManager
                ->getRepository(User::class)
                ->findOneBy(['email' => $emailUser]);

            if ($adherentASupprimer !== null) {
                $entityManager->remove($adherentASupprimer);
            }

            if ($userASupprimer !== null) {
                $entityManager->remove($userASupprimer);
            }

            $entityManager->flush();
        }
    }

    public function testDetailAdherentAfficheToutesLesInformations(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(6));
        $emailUser = 'test-detail-' . $suffixe . '@example.test';
        $emailAdherent = 'adherent-detail-' . $suffixe . '@example.test';
        $numeroAdherent = 'DET-' . strtoupper($suffixe);

        $user = new User();
        $user->setEmail($emailUser);
        $user->setPassword('mot-de-passe-test');
        $user->setNom('Test');
        $user->setPrenom('Detail');
        $user->setRoles(['ROLE_USER']);

        $adherent = new Adherent();
        $adherent->setNom('Durand');
        $adherent->setPrenom('Marie');
        $adherent->setEmail($emailAdherent);
        $adherent->setNumeroAdherent($numeroAdherent);
        $adherent->setDateInscription(new \DateTimeImmutable('2026-01-15'));

        $entityManager->persist($user);
        $entityManager->persist($adherent);
        $entityManager->flush();

        $idAdherent = $adherent->getId();

        try {
            $client->loginUser($user);

            $crawler = $client->request('GET', '/adherents/' . $idAdherent);

            self::assertResponseIsSuccessful();

            // Titre de la fiche
            self::assertSelectorTextContains('h1', 'Fiche adhérent');

            // Informations personnelles
            self::assertSelectorTextContains('.card-header h4', 'Marie Durand');
            self::assertSelectorTextContains('.card-body', $numeroAdherent);
            self::assertSelectorTextContains('.card-body', $emailAdherent);
            self::assertSelectorTextContains('.card-body', 'Durand');
            self::assertSelectorTextContains('.card-body', 'Marie');
            self::assertSelectorTextContains('.card-body', '15/01/2026');

            // Statistiques
            self::assertSelectorTextContains('.text-warning', '0');
            self::assertSelectorTextContains('.text-danger', '0');

            // Historique vide
            self::assertSelectorTextContains(
                '.alert-info',
                "Cet adhérent n'a encore effectué aucun emprunt."
            );

            // Navigation
            self::assertSelectorExists('a[href*="/modifier"]');
            self::assertSelectorTextContains('.container > .d-flex a.btn-outline-secondary', 'Retour aux adhérents');
        } finally {
            $entityManager->clear();

            $adherentASupprimer = $entityManager
                ->getRepository(Adherent::class)
                ->find($idAdherent);

            $userASupprimer = $entityManager
                ->getRepository(User::class)
                ->findOneBy(['email' => $emailUser]);

            if ($adherentASupprimer !== null) {
                $entityManager->remove($adherentASupprimer);
            }

            if ($userASupprimer !== null) {
                $entityManager->remove($userASupprimer);
            }

            $entityManager->flush();
        }
    }

    public function testHistoriqueAdherentAfficheLesTroisStatutsEmprunt(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(6));
        $emailUser = 'test-historique-' . $suffixe . '@example.test';
        $emailAdherent = 'historique-' . $suffixe . '@example.test';

        $user = new User();
        $user->setEmail($emailUser);
        $user->setPassword('mot-de-passe-test');
        $user->setNom('Test');
        $user->setPrenom('Historique');
        $user->setRoles(['ROLE_USER']);

        $categorie = new Categorie();
        $categorie->setNom('Categorie-' . $suffixe);

        $adherent = new Adherent();
        $adherent->setNom('Historique');
        $adherent->setPrenom('Marie');
        $adherent->setEmail($emailAdherent);
        $adherent->setNumeroAdherent('HIST-' . strtoupper($suffixe));
        $adherent->setDateInscription(new \DateTimeImmutable('2026-01-15'));

        $dateEmprunt = new \DateTimeImmutable('-30 days');

        $livreEnCours = new Livre();
        $livreEnCours->setTitre('Livre en cours ' . $suffixe);
        $livreEnCours->setAuteur('Auteur test');
        $livreEnCours->setIsbn('CO' . strtoupper($suffixe));
        $livreEnCours->setCategorie($categorie);

        $livreEnRetard = new Livre();
        $livreEnRetard->setTitre('Livre en retard ' . $suffixe);
        $livreEnRetard->setAuteur('Auteur test');
        $livreEnRetard->setIsbn('RE' . strtoupper($suffixe));
        $livreEnRetard->setCategorie($categorie);

        $livreRetourne = new Livre();
        $livreRetourne->setTitre('Livre retourne ' . $suffixe);
        $livreRetourne->setAuteur('Auteur test');
        $livreRetourne->setIsbn('RT' . strtoupper($suffixe));
        $livreRetourne->setCategorie($categorie);

        $empruntEnCours = new Emprunt();
        $empruntEnCours
            ->setLivre($livreEnCours)
            ->setAdherent($adherent)
            ->setDateEmprunt($dateEmprunt)
            ->setDateRetourPrevue(new \DateTimeImmutable('+10 days'));

        $empruntEnRetard = new Emprunt();
        $empruntEnRetard
            ->setLivre($livreEnRetard)
            ->setAdherent($adherent)
            ->setDateEmprunt($dateEmprunt)
            ->setDateRetourPrevue(new \DateTimeImmutable('-10 days'));

        $empruntRetourne = new Emprunt();
        $empruntRetourne
            ->setLivre($livreRetourne)
            ->setAdherent($adherent)
            ->setDateEmprunt($dateEmprunt)
            ->setDateRetourPrevue(new \DateTimeImmutable('-20 days'))
            ->setDateRetourEffective(new \DateTimeImmutable('-15 days'));

        foreach ([
            $user,
            $categorie,
            $adherent,
            $livreEnCours,
            $livreEnRetard,
            $livreRetourne,
            $empruntEnCours,
            $empruntEnRetard,
            $empruntRetourne,
        ] as $entite) {
            $entityManager->persist($entite);
        }

        $entityManager->flush();

        $idAdherent = $adherent->getId();

        try {
            $client->loginUser($user);

            $client->request('GET', '/adherents/' . $idAdherent);

            self::assertResponseIsSuccessful();

            // Les trois livres doivent apparaître dans l'historique.
            self::assertSelectorTextContains('tbody', $livreEnCours->getTitre());
            self::assertSelectorTextContains('tbody', $livreEnRetard->getTitre());
            self::assertSelectorTextContains('tbody', $livreRetourne->getTitre());

            // Vérification des trois statuts.
            self::assertSelectorTextContains('tbody', 'En cours');
            self::assertSelectorTextContains('tbody', 'En retard');
            self::assertSelectorTextContains('tbody', 'Retourné');

            // Vérification des compteurs.
            self::assertSelectorTextContains('.text-warning', '2');
            self::assertSelectorTextContains('.text-danger', '1');

            // L'historique contient exactement trois emprunts.
            self::assertCount(3, $client->getCrawler()->filter('tbody tr'));
        } finally {
            $entityManager->clear();

            $adherentASupprimer = $entityManager
                ->getRepository(Adherent::class)
                ->find($idAdherent);

            if ($adherentASupprimer !== null) {
                $empruntsASupprimer = $entityManager
                    ->getRepository(Emprunt::class)
                    ->findBy(['adherent' => $adherentASupprimer]);

                foreach ($empruntsASupprimer as $empruntASupprimer)  {
                    $entityManager->remove($empruntASupprimer);
                }
            }

            $entityManager->remove(
                $entityManager->getRepository(Livre::class)
                     ->findOneBy(['isbn' => 'CO' . strtoupper($suffixe)])
            );

            $entityManager->remove(
                $entityManager->getRepository(Livre::class)
                    ->findOneBy(['isbn' => 'RE' . strtoupper($suffixe)])
            );

            $entityManager->remove(
                $entityManager->getRepository(Livre::class)
                    ->findOneBy(['isbn' => 'RT' . strtoupper($suffixe)])
            );

            $entityManager->remove(
                $entityManager->getRepository(Categorie::class)
                    ->findOneBy(['nom' => 'Categorie-' . $suffixe])
            );

            $userASupprimer = $entityManager
                ->getRepository(User::class)
                ->findOneBy(['email' => $emailUser]);

            if ($userASupprimer !== null) {
                $entityManager->remove($userASupprimer);
            }

            $entityManager->flush();
        }
    }

    public function testModificationAdherentEnregistreLesModificationsEnBase(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(5));
        $emailUser = 'test-modification-' . $suffixe . '@example.test';
        $emailAdherent = 'ancien-' . $suffixe . '@example.test';
        $nouvelEmail = 'nouveau-' . $suffixe . '@example.test';
        $numeroAdherent = 'ADH-' . $suffixe;

        $user = new User();
        $user->setEmail($emailUser);
        $user->setPassword('mot-de-passe-test');
        $user->setNom('Test');
        $user->setPrenom('Modification');
        $user->setRoles(['ROLE_USER']);

        $adherent = new Adherent();
        $adherent->setNom('AncienNom');
        $adherent->setPrenom('AncienPrenom');
        $adherent->setEmail($emailAdherent);
        $adherent->setNumeroAdherent($numeroAdherent);
        $adherent->setDateInscription(new \DateTimeImmutable('2026-01-15'));

        $entityManager->persist($user);
        $entityManager->persist($adherent);
        $entityManager->flush();

        $idAdherent = $adherent->getId();

        try {
            $client->loginUser($user);

            $crawler = $client->request(
                'GET',
                '/adherents/' . $idAdherent . '/modifier'
            );

            self::assertResponseIsSuccessful();
            self::assertSelectorTextContains('h1', 'Modifier un adhérent');

            self::assertSame(
                'AncienNom',
                $crawler->filter('#adherent_nom')->attr('value')
            );

            $form = $crawler->selectButton('Enregistrer les modifications')->form();

            $form['adherent[nom]'] = 'NouveauNom';
            $form['adherent[prenom]'] = 'NouveauPrenom';
            $form['adherent[email]'] = $nouvelEmail;
            $form['adherent[numeroAdherent]'] = 'MOD-' . $suffixe;
            $form['adherent[dateInscription]'] = '2026-02-20';

            $client->submit($form);

            self::assertResponseRedirects('/adherents/');

            $entityManager->clear();

            $adherentModifie = $entityManager
                ->getRepository(Adherent::class)
                ->find($idAdherent);

            self::assertNotNull($adherentModifie);
            self::assertSame('NouveauNom', $adherentModifie->getNom());
            self::assertSame('NouveauPrenom', $adherentModifie->getPrenom());
            self::assertSame($nouvelEmail, $adherentModifie->getEmail());
            self::assertSame('MOD-' . $suffixe, $adherentModifie->getNumeroAdherent());
            self::assertSame(
                '2026-02-20',
                $adherentModifie->getDateInscription()->format('Y-m-d')
            );
        } finally {
            $entityManager->clear();

            $adherentASupprimer = $entityManager
                ->getRepository(Adherent::class)
                ->find($idAdherent);

            if ($adherentASupprimer !== null) {
                $entityManager->remove($adherentASupprimer);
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

    public function testSuppressionAdherentSansHistorique(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(5));
        $emailUser = 'test-suppression-' . $suffixe . '@example.test';
        $emailAdherent = 'adherent-suppression-' . $suffixe . '@example.test';
        $numeroAdherent = 'SUP-' . $suffixe;

        $user = new User();
        $user->setEmail($emailUser);
        $user->setPassword('mot-de-passe-test');
        $user->setNom('Test');
        $user->setPrenom('Suppression');
        $user->setRoles(['ROLE_USER']);

        $adherent = new Adherent();
        $adherent->setNom('AdherentASupprimer');
        $adherent->setPrenom('Test');
        $adherent->setEmail($emailAdherent);
        $adherent->setNumeroAdherent($numeroAdherent);
        $adherent->setDateInscription(new \DateTimeImmutable('2026-01-15'));

        $entityManager->persist($user);
        $entityManager->persist($adherent);
        $entityManager->flush();

        $idAdherent = $adherent->getId();

        try {
            $client->loginUser($user);

            $crawler = $client->request('GET', '/adherents/');

            self::assertResponseIsSuccessful();

            $formulaire = $crawler->filter(
                sprintf('form[action="/adherents/%d/supprimer"]', $idAdherent)
            );

            self::assertCount(1, $formulaire);

            $client->submit($formulaire->form());

            self::assertResponseRedirects('/adherents/');

            $entityManager->clear();

            $adherentSupprime = $entityManager
                ->getRepository(Adherent::class)
                ->find($idAdherent);

            self::assertNull($adherentSupprime);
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

    public function testSuppressionAdherentAvecJetonCsrfInvalideEstRefusee(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(5));
        $emailUser = 'test-csrf-adherent-' . $suffixe . '@example.test';
        $emailAdherent = 'adherent-csrf-' . $suffixe . '@example.test';

        $user = new User();
        $user->setEmail($emailUser);
        $user->setPassword('mot-de-passe-test');
        $user->setNom('Test');
        $user->setPrenom('CSRF');
        $user->setRoles(['ROLE_USER']);

        $adherent = new Adherent();
        $adherent->setNom('AdherentCSRF');
        $adherent->setPrenom('Test');
        $adherent->setEmail($emailAdherent);
        $adherent->setNumeroAdherent('CSRF-' . $suffixe);
        $adherent->setDateInscription(new \DateTimeImmutable('2026-01-15'));

        $entityManager->persist($user);
        $entityManager->persist($adherent);
        $entityManager->flush();

        $idAdherent = $adherent->getId();

        try {
            $client->loginUser($user);

            $client->request(
                'POST',
                '/adherents/' . $idAdherent . '/supprimer',
                ['_token' => 'jeton-invalide']
            );

            self::assertResponseStatusCodeSame(403);

            $entityManager->clear();

            $adherentConserve = $entityManager
                ->getRepository(Adherent::class)
                ->find($idAdherent);

            self::assertNotNull($adherentConserve);
            self::assertSame('AdherentCSRF', $adherentConserve->getNom());
        } finally {
            $entityManager->clear();

            $adherentASupprimer = $entityManager
                ->getRepository(Adherent::class)
                ->find($idAdherent);

            if ($adherentASupprimer !== null) {
                $entityManager->remove($adherentASupprimer);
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

    public function testSuppressionAdherentAvecHistoriqueEmpruntEstRefusee(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(5));
        $emailUser = 'test-historique-adherent-' . $suffixe . '@example.test';
        $emailAdherent = 'historique-' . $suffixe . '@example.test';

        $user = new User();
        $user->setEmail($emailUser);
        $user->setPassword('mot-de-passe-test');
        $user->setNom('Test');
        $user->setPrenom('Historique');
        $user->setRoles(['ROLE_USER']);

        $categorie = new Categorie();
        $categorie->setNom('Categorie historique ' . $suffixe);

        $adherent = new Adherent();
        $adherent->setNom('AdherentHistorique');
        $adherent->setPrenom('Test');
        $adherent->setEmail($emailAdherent);
        $adherent->setNumeroAdherent('HIST-' . $suffixe);
        $adherent->setDateInscription(new \DateTimeImmutable('2026-01-15'));

        $livre = new Livre();
        $livre->setTitre('Livre historique ' . $suffixe);
        $livre->setAuteur('Auteur test');
        $livre->setIsbn('HIST-' . $suffixe);
        $livre->setCategorie($categorie);

        $emprunt = new Emprunt();
        $emprunt->setAdherent($adherent);
        $emprunt->setLivre($livre);
        $emprunt->setDateEmprunt(new \DateTimeImmutable('-30 days'));
        $emprunt->setDateRetourPrevue(new \DateTimeImmutable('-20 days'));
        $emprunt->setDateRetourEffective(new \DateTimeImmutable('-15 days'));

        $entityManager->persist($user);
        $entityManager->persist($categorie);
        $entityManager->persist($adherent);
        $entityManager->persist($livre);
        $entityManager->persist($emprunt);
        $entityManager->flush();

        $idAdherent = $adherent->getId();

        try {
            $client->loginUser($user);

            $crawler = $client->request('GET', '/adherents/');

            self::assertResponseIsSuccessful();

            $formulaire = $crawler->filter(
                sprintf('form[action="/adherents/%d/supprimer"]', $idAdherent)
            );

            self::assertCount(1, $formulaire);

            $client->submit($formulaire->form());

            self::assertResponseRedirects('/adherents/');

            $crawler = $client->followRedirect();

            self::assertSelectorTextContains(
                '.alert-danger',
                'Impossible de supprimer cet adhérent : il possède un historique d’emprunts.'
            );

            $entityManager->clear();

            $adherentConserve = $entityManager
                ->getRepository(Adherent::class)
                ->find($idAdherent);

            self::assertNotNull($adherentConserve);
            self::assertSame('AdherentHistorique', $adherentConserve->getNom());

            self::assertSame(
                1,
                $entityManager->getRepository(Emprunt::class)
                    ->count(['adherent' => $adherentConserve])
            );
        } finally {
            $entityManager->clear();

            $adherentASupprimer = $entityManager
                ->getRepository(Adherent::class)
                ->find($idAdherent);

            if ($adherentASupprimer !== null) {
                foreach ($adherentASupprimer->getEmprunts() as $empruntASupprimer) {
                    $entityManager->remove($empruntASupprimer);
                }

                $entityManager->remove($adherentASupprimer);
            }

            $livreASupprimer = $entityManager
                ->getRepository(Livre::class)
                ->findOneBy(['isbn' => 'HIST-' . $suffixe]);

            if ($livreASupprimer !== null) {
                $entityManager->remove($livreASupprimer);
            }

            $categorieASupprimer = $entityManager
                ->getRepository(Categorie::class)
                ->findOneBy(['nom' => 'Categorie historique ' . $suffixe]);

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
