<?php

namespace App\Tests\Entity;

use App\Entity\Categorie;
use App\Entity\Emprunt;
use App\Entity\Livre;
use PHPUnit\Framework\TestCase;

class LivreTest extends TestCase
{
    public function testLivreEstInitialiseCorrectement(): void
    {
        $livre = new Livre();

        self::assertNull($livre->getId());
        self::assertNull($livre->getTitre());
        self::assertNull($livre->getAuteur());
        self::assertNull($livre->getIsbn());
        self::assertNull($livre->getAnneePublication());
        self::assertNull($livre->getCategorie());
        self::assertCount(0, $livre->getEmprunts());
    }

    public function testTitrePeutEtreDefini(): void
    {
        $livre = new Livre();

        $resultat = $livre->setTitre('Les Misérables');

        self::assertSame($livre, $resultat);
        self::assertSame('Les Misérables', $livre->getTitre());
    }

    public function testAuteurPeutEtreDefini(): void
    {
        $livre = new Livre();

        $resultat = $livre->setAuteur('Victor Hugo');

        self::assertSame($livre, $resultat);
        self::assertSame('Victor Hugo', $livre->getAuteur());
    }

    public function testIsbnPeutEtreDefini(): void
    {
        $livre = new Livre();

        $resultat = $livre->setIsbn('9782253096344');

        self::assertSame($livre, $resultat);
        self::assertSame('9782253096344', $livre->getIsbn());
    }

    public function testAnneePublicationPeutEtreDefinie(): void
    {
        $livre = new Livre();

        $resultat = $livre->setAnneePublication(1862);

        self::assertSame($livre, $resultat);
        self::assertSame(1862, $livre->getAnneePublication());
    }

    public function testAnneePublicationPeutEtreNulle(): void
    {
        $livre = new Livre();

        $livre->setAnneePublication(1862);
        $livre->setAnneePublication(null);

        self::assertNull($livre->getAnneePublication());
    }

    public function testCategoriePeutEtreAssociee(): void
    {
        $livre = new Livre();
        $categorie = new Categorie();

        $resultat = $livre->setCategorie($categorie);

        self::assertSame($livre, $resultat);
        self::assertSame($categorie, $livre->getCategorie());
    }

    public function testAjoutEmpruntSynchroniseLeLivre(): void
    {
        $livre = new Livre();
        $emprunt = new Emprunt();

        $resultat = $livre->addEmprunt($emprunt);

        self::assertSame($livre, $resultat);
        self::assertCount(1, $livre->getEmprunts());
        self::assertTrue($livre->getEmprunts()->contains($emprunt));
        self::assertSame($livre, $emprunt->getLivre());
    }

    public function testAjoutRepeteDuMemeEmpruntNeCreePasDeDoublon(): void
    {
        $livre = new Livre();
        $emprunt = new Emprunt();

        $livre->addEmprunt($emprunt);
        $livre->addEmprunt($emprunt);

        self::assertCount(1, $livre->getEmprunts());
    }

    public function testSuppressionEmpruntRetireEmpruntDeLaCollection(): void
    {
        $livre = new Livre();
        $emprunt = new Emprunt();

        $livre->addEmprunt($emprunt);
        $resultat = $livre->removeEmprunt($emprunt);

        self::assertSame($livre, $resultat);
        self::assertCount(0, $livre->getEmprunts());
        self::assertFalse($livre->getEmprunts()->contains($emprunt));
    }
}
