<?php

namespace App\DataFixtures;

use App\Entity\Adherent;
use App\Entity\Categorie;
use App\Entity\Emprunt;
use App\Entity\Livre;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher,
        #[Autowire('%env(APP_FIXTURES_ADMIN_PASSWORD)%')]
        private string $adminPassword
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        // ==================================================
        // 1. CATÉGORIES
        // ==================================================

        $categoriesData = [
            'Roman' => 'Romans français et étrangers.',
            'Informatique' => 'Programmation, réseaux et informatique.',
            'Histoire' => 'Histoire ancienne et contemporaine.',
            'Sciences' => 'Sciences, nature et découvertes.',
            'Jeunesse' => 'Livres destinés aux jeunes lecteurs.',
        ];

        $categories = [];

        foreach ($categoriesData as $nom => $description) {
            $categorie = new Categorie();
            $categorie
                ->setNom($nom)
                ->setDescription($description);

            $manager->persist($categorie);
            $categories[$nom] = $categorie;
        }

        // ==================================================
        // 2. LIVRES
        // ==================================================

        $livresData = [
            ['Le Petit Prince', 'Antoine de Saint-Exupéry', '9782070612758', 1943, 'Roman'],
            ['Les Misérables', 'Victor Hugo', '9782253096344', 1862, 'Roman'],
            ['L’Étranger', 'Albert Camus', '9782070360024', 1942, 'Roman'],

            ['Clean Code', 'Robert C. Martin', '9780132350884', 2008, 'Informatique'],
            ['Design Patterns', 'Erich Gamma', '9780201633610', 1994, 'Informatique'],
            ['PHP et MySQL', 'Luke Welling', '9782746092530', 2017, 'Informatique'],

            ['Les Rois maudits', 'Maurice Druon', '9782266315554', 1955, 'Histoire'],
            ['Histoire de France', 'Jules Michelet', '9782080701234', 1833, 'Histoire'],
            ['Le Siècle des Lumières', 'Pierre Chaunu', '9782012789632', 1971, 'Histoire'],

            ['Une brève histoire du temps', 'Stephen Hawking', '9782081370362', 1988, 'Sciences'],
            ['Le Hasard et la Nécessité', 'Jacques Monod', '9782070351351', 1970, 'Sciences'],
            ['L’Univers élégant', 'Brian Greene', '9782080800304', 1999, 'Sciences'],

            ['Harry Potter à l’école des sorciers', 'J. K. Rowling', '9782070643028', 1997, 'Jeunesse'],
            ['Le Petit Nicolas', 'René Goscinny', '9782070364237', 1960, 'Jeunesse'],
            ['Matilda', 'Roald Dahl', '9782070513353', 1988, 'Jeunesse'],
        ];

        $livres = [];

        foreach ($livresData as [$titre, $auteur, $isbn, $annee, $categorieNom]) {
            $livre = new Livre();
            $livre
                ->setTitre($titre)
                ->setAuteur($auteur)
                ->setIsbn($isbn)
                ->setAnneePublication($annee)
                ->setCategorie($categories[$categorieNom]);

            $manager->persist($livre);
            $livres[] = $livre;
        }

        // ==================================================
        // 3. ADHÉRENTS
        // ==================================================

        $adherentsData = [
            ['Martin', 'Sophie', 'sophie.martin@example.test', 'ADH-0001'],
            ['Bernard', 'Thomas', 'thomas.bernard@example.test', 'ADH-0002'],
            ['Petit', 'Julie', 'julie.petit@example.test', 'ADH-0003'],
            ['Robert', 'Lucas', 'lucas.robert@example.test', 'ADH-0004'],
            ['Richard', 'Emma', 'emma.richard@example.test', 'ADH-0005'],
        ];

        $adherents = [];

        foreach ($adherentsData as [$nom, $prenom, $email, $numero]) {
            $adherent = new Adherent();
            $adherent
                ->setNom($nom)
                ->setPrenom($prenom)
                ->setEmail($email)
                ->setNumeroAdherent($numero)
                ->setDateInscription(new \DateTimeImmutable('-3 months'));

            $manager->persist($adherent);
            $adherents[] = $adherent;
        }

        // ==================================================
        // 4. EMPRUNTS
        // ==================================================

        $empruntsData = [
            // Emprunts en cours
            [0, 0, '-10 days', '+20 days', null],
            [3, 1, '-7 days', '+23 days', null],
            [6, 2, '-5 days', '+25 days', null],
            [9, 3, '-2 days', '+28 days', null],

            // Emprunts terminés
            [1, 4, '-30 days', '-16 days', '-18 days'],
            [12, 0, '-25 days', '-11 days', '-12 days'],
        ];

        foreach ($empruntsData as [$livreIndex, $adherentIndex, $dateEmprunt, $datePrevue, $dateEffective]) {
            $emprunt = new Emprunt();
            $emprunt
                ->setLivre($livres[$livreIndex])
                ->setAdherent($adherents[$adherentIndex])
                ->setDateEmprunt(new \DateTimeImmutable($dateEmprunt))
                ->setDateRetourPrevue(new \DateTimeImmutable($datePrevue))
                ->setDateRetourEffective(
                    $dateEffective !== null
                        ? new \DateTimeImmutable($dateEffective)
                        : null
                );

            $manager->persist($emprunt);
        }

        // ==================================================
        // 5. ADMINISTRATEUR
        // ==================================================

        if (trim($this->adminPassword) === '') {
            throw new \RuntimeException(
                'La variable APP_FIXTURES_ADMIN_PASSWORD ne peut pas être vide.'
            );
        }

        $admin = new User();
        $admin
            ->setNom('Administrateur')
            ->setPrenom('Bibliothèque')
            ->setEmail('admin@bibliotheque.local')
            ->setRoles(['ROLE_ADMIN'])
            ->setPassword(
                $this->passwordHasher->hashPassword(
                    $admin,
                    $this->adminPassword
                )
            );

        $manager->persist($admin);

        // ==================================================
        // 6. ENREGISTREMENT
        // ==================================================

        $manager->flush();
    }
}

