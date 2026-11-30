<?php

namespace App\Tests\Entity;

use App\Entity\Categorie;
use App\Entity\Livre;
use PHPUnit\Framework\TestCase;

class CategorieTest extends TestCase
{
    public function testCategorieEstInitialiseeCorrectement(): void
    {
        $categorie = new Categorie();

        self::assertNull($categorie->getId());
        self::assertNull($categorie->getNom());
        self::assertNull($categorie->getDescription());
        self::assertCount(0, $categorie->getLivres());
    }

    public function testNomEstNettoyeDesEspacesInutiles(): void
    {
        $categorie = new Categorie();

        $resultat = $categorie->setNom('  Informatique  ');

        self::assertSame($categorie, $resultat);
        self::assertSame('Informatique', $categorie->getNom());
    }

    public function testDescriptionEstNettoyeeDesEspacesInutiles(): void
    {
        $categorie = new Categorie();

        $categorie->setDescription('  Livres techniques  ');

        self::assertSame(
            'Livres techniques',
            $categorie->getDescription()
        );
    }

    public function testDescriptionPeutEtreNulle(): void
    {
        $categorie = new Categorie();

        $categorie->setDescription(null);

        self::assertNull($categorie->getDescription());
    }

    public function testAjoutLivreSynchroniseLaCategorie(): void
    {
        $categorie = new Categorie();
        $livre = new Livre();

        $resultat = $categorie->addLivre($livre);

        self::assertSame($categorie, $resultat);
        self::assertCount(1, $categorie->getLivres());
        self::assertTrue($categorie->getLivres()->contains($livre));
        self::assertSame($categorie, $livre->getCategorie());
    }

    public function testAjoutRepeteDuMemeLivreNeCreePasDeDoublon(): void
    {
        $categorie = new Categorie();
        $livre = new Livre();

        $categorie->addLivre($livre);
        $categorie->addLivre($livre);

        self::assertCount(1, $categorie->getLivres());
    }

    public function testSuppressionLivreRetireLeLivreDeLaCollection(): void
    {
        $categorie = new Categorie();
        $livre = new Livre();

        $categorie->addLivre($livre);
        $resultat = $categorie->removeLivre($livre);

        self::assertSame($categorie, $resultat);
        self::assertCount(0, $categorie->getLivres());
        self::assertFalse($categorie->getLivres()->contains($livre));
    }
}
