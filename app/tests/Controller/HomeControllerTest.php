<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Entity\Adherent;
use App\Entity\Categorie;
use App\Entity\Emprunt;
use App\Entity\Livre;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HomeControllerTest extends WebTestCase
{
    public function testTableauDeBordEstAccessibleEtAfficheLesStatistiques(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $suffixe = bin2hex(random_bytes(5));

        $utilisateur = new User();
        $utilisateur
            ->setEmail('dashboard-' . $suffixe . '@bibliotheque.local')
            ->setPassword('motdepasse-test')
            ->setNom('Test')
            ->setPrenom('Dashboard')
            ->setRoles(['ROLE_USER']);

        $entityManager->persist($utilisateur);
        $entityManager->flush();

        try {
            $client->loginUser($utilisateur);

            $client->request('GET', '/');

            self::assertResponseIsSuccessful();

            self::assertSelectorTextContains(
                'h1',
                'Tableau de bord administrateur'
            );

            self::assertSelectorTextContains(
                'body',
                "Vue générale de l'activité de votre bibliothèque."
            );

            self::assertSelectorTextContains('body', 'Total des livres');
            self::assertSelectorTextContains('body', 'Adhérents');
            self::assertSelectorTextContains('body', 'Emprunts en cours');
            self::assertSelectorTextContains('body', 'Emprunts en retard');

            self::assertSelectorExists('a[href="/livres/"]');
            self::assertSelectorExists('a[href="/adherents/"]');
            self::assertSelectorExists('a[href="/emprunts/"]');
            self::assertSelectorExists('a[href="/emprunts/historique"]');

            self::assertSelectorTextContains(
                '.card-header h2',
                'Derniers emprunts'
            );
        } finally {
            $entityManager->clear();

            $utilisateurASupprimer = $entityManager
                ->getRepository(User::class)
                ->findOneBy([
                    'email' => 'dashboard-' . $suffixe . '@bibliotheque.local',
                ]);

            if ($utilisateurASupprimer !== null) {
                $entityManager->remove($utilisateurASupprimer);
            }

            $entityManager->flush();
        }
    }

    public function testStatistiquesEtCinqDerniersEmprunts(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $livresAvant = $entityManager->getRepository(Livre::class)->count([]);
        $adherentsAvant = $entityManager->getRepository(Adherent::class)->count([]);
        $empruntsEnCoursAvant = $entityManager
            ->getRepository(Emprunt::class)
            ->countEnCours();
        $empruntsEnRetardAvant = $entityManager
            ->getRepository(Emprunt::class)
            ->countEnRetard();

        $suffixe = bin2hex(random_bytes(5));

        $utilisateur = new User();
        $utilisateur
            ->setEmail('dashboard-stats-' . $suffixe . '@bibliotheque.local')
            ->setPassword('motdepasse-test')
            ->setNom('Test')
            ->setPrenom('Statistiques')
            ->setRoles(['ROLE_USER']);

        $categorie = new Categorie();
        $categorie->setNom('Catégorie dashboard ' . $suffixe);

        $adherent = new Adherent();
        $adherent
            ->setNom('Martin')
            ->setPrenom('Sophie')
            ->setEmail('dashboard-adherent-' . $suffixe . '@bibliotheque.local')
            ->setNumeroAdherent('ADH-DASH-' . $suffixe)
            ->setDateInscription(new \DateTimeImmutable('today'));

        $livres = [];
        $emprunts = [];

        $entityManager->persist($utilisateur);
        $entityManager->persist($categorie);
        $entityManager->persist($adherent);

        // Création de six livres et de six emprunts.
        for ($i = 1; $i <= 6; $i++) {
            $livre = new Livre();
            $livre
                ->setTitre('Livre dashboard ' . $i . ' ' . $suffixe)
                ->setAuteur('Auteur dashboard')
                ->setIsbn('DASH-' . $i . '-' . $suffixe)
                ->setAnneePublication(2020)
                ->setCategorie($categorie);

            $emprunt = new Emprunt();
            $emprunt
                ->setLivre($livre)
                ->setAdherent($adherent)
                ->setDateEmprunt(new \DateTimeImmutable('-' . (7 - $i) . ' days'))
                ->setDateRetourPrevue(
                    $i <= 2
                        ? new \DateTimeImmutable('-1 day')
                        : new \DateTimeImmutable('+10 days')
                )
                ->setDateRetourEffective(
                    $i <= 2
                        ? null
                        : ($i === 3
                            ? new \DateTimeImmutable('-1 day')
                            : ($i === 6
                                ? new \DateTimeImmutable('today')
                                : null ))
                );

            $livres[] = $livre;
            $emprunts[] = $emprunt;

            $entityManager->persist($livre);
            $entityManager->persist($emprunt);
        }

        $entityManager->flush();

        try {
            $client->loginUser($utilisateur);

            $crawler = $client->request('GET', '/');

            self::assertResponseIsSuccessful();

            // Vérification des quatre statistiques.
            $cartes = $crawler->filter('.row.g-4 .card');

            self::assertCount(4, $cartes);

            self::assertSame(
                (string) ($livresAvant + 6),
                trim($cartes->eq(0)->filter('h2')->text())
            );

            self::assertSame(
                (string) ($adherentsAvant + 1),
                trim($cartes->eq(1)->filter('h2')->text())
            );

            self::assertSame(
                (string) ($empruntsEnCoursAvant + 4),
                trim($cartes->eq(2)->filter('h2')->text())
            );

            self::assertSame(
                (string) ($empruntsEnRetardAvant + 2),
                trim($cartes->eq(3)->filter('h2')->text())
            );

            // Vérification de la limite de cinq derniers emprunts.
            $lignes = $crawler->filter('section tbody tr');

            self::assertCount(5, $lignes);

            // Le sixième emprunt, le plus ancien, ne doit pas apparaître.
            self::assertSelectorTextNotContains(
                'section',
                'Livre dashboard 1 ' . $suffixe
            );

            // Les cinq emprunts les plus récents doivent apparaître.
            for ($i = 2; $i <= 6; $i++) {
                self::assertSelectorTextContains(
                    'section',
                    'Livre dashboard ' . $i . ' ' . $suffixe
                );
            }

            // Vérification de l'ordre chronologique décroissant.
            $premiereLigne = $lignes->eq(0)->text();
            $derniereLigne = $lignes->eq(4)->text();

            self::assertStringContainsString(
                'Livre dashboard 6 ' . $suffixe,
                $premiereLigne
            );

            self::assertStringContainsString(
                'Livre dashboard 2 ' . $suffixe,
                $derniereLigne
            );

            // Vérification des trois statuts présents.
            self::assertSelectorTextContains('section', 'En retard');
            self::assertSelectorTextContains('section', 'En cours');
            self::assertSelectorTextContains('section', 'Retourné');

        } finally {
            $entityManager->clear();

            foreach ($emprunts as $emprunt) {
                $empruntASupprimer = $entityManager
                    ->getRepository(Emprunt::class)
                    ->find($emprunt->getId());

                if ($empruntASupprimer !== null) {
                    $entityManager->remove($empruntASupprimer);
                }
            }

            $adherentASupprimer = $entityManager
                ->getRepository(Adherent::class)
                ->findOneBy([
                    'email' => 'dashboard-adherent-' . $suffixe . '@bibliotheque.local',
                ]);

            if ($adherentASupprimer !== null) {
                $entityManager->remove($adherentASupprimer);
            }

            foreach ($livres as $livre) {
                $livreASupprimer = $entityManager
                    ->getRepository(Livre::class)
                    ->findOneBy(['isbn' => $livre->getIsbn()]);

                if ($livreASupprimer !== null) {
                    $entityManager->remove($livreASupprimer);
                }
            }

            $categorieASupprimer = $entityManager
                ->getRepository(Categorie::class)
                ->findOneBy([
                    'nom' => 'Catégorie dashboard ' . $suffixe,
                ]);

            if ($categorieASupprimer !== null) {
                $entityManager->remove($categorieASupprimer);
            }

            $utilisateurASupprimer = $entityManager
                ->getRepository(User::class)
                ->findOneBy([
                    'email' => 'dashboard-stats-' . $suffixe . '@bibliotheque.local',
                ]);

            if ($utilisateurASupprimer !== null) {
                $entityManager->remove($utilisateurASupprimer);
            }

            $entityManager->flush();
        }
    }
}
