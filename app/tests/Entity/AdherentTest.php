<?php

namespace App\Tests\Entity;

use App\Entity\Adherent;
use App\Entity\Emprunt;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class AdherentTest extends TestCase
{
    public function testAdherentEstInitialiseCorrectement(): void
    {
        $adherent = new Adherent();

        self::assertNull($adherent->getId());
        self::assertNull($adherent->getNom());
        self::assertNull($adherent->getPrenom());
        self::assertNull($adherent->getEmail());
        self::assertNull($adherent->getNumeroAdherent());
        self::assertNull($adherent->getDateInscription());
        self::assertCount(0, $adherent->getEmprunts());
    }

    public function testNomPeutEtreDefini(): void
    {
        $adherent = new Adherent();

        $resultat = $adherent->setNom('Dupont');

        self::assertSame($adherent, $resultat);
        self::assertSame('Dupont', $adherent->getNom());
    }

    public function testPrenomPeutEtreDefini(): void
    {
        $adherent = new Adherent();

        $resultat = $adherent->setPrenom('Jean');

        self::assertSame($adherent, $resultat);
        self::assertSame('Jean', $adherent->getPrenom());
    }

    public function testEmailEstNormalise(): void
    {
        $adherent = new Adherent();

        $resultat = $adherent->setEmail('  JEAN.DUPONT@EXEMPLE.FR  ');

        self::assertSame($adherent, $resultat);
        self::assertSame(
            'jean.dupont@exemple.fr',
            $adherent->getEmail()
        );
    }

    public function testNumeroAdherentPeutEtreDefini(): void
    {
        $adherent = new Adherent();

        $resultat = $adherent->setNumeroAdherent('ADH-0001');

        self::assertSame($adherent, $resultat);
        self::assertSame('ADH-0001', $adherent->getNumeroAdherent());
    }

    public function testDateInscriptionPeutEtreDefinie(): void
    {
        $adherent = new Adherent();
        $date = new DateTimeImmutable('2026-01-15');

        $resultat = $adherent->setDateInscription($date);

        self::assertSame($adherent, $resultat);
        self::assertSame($date, $adherent->getDateInscription());
    }

    public function testAjoutEmpruntSynchroniseAdherent(): void
    {
        $adherent = new Adherent();
        $emprunt = new Emprunt();

        $resultat = $adherent->addEmprunt($emprunt);

        self::assertSame($adherent, $resultat);
        self::assertCount(1, $adherent->getEmprunts());
        self::assertTrue($adherent->getEmprunts()->contains($emprunt));
        self::assertSame($adherent, $emprunt->getAdherent());
    }

    public function testAjoutRepeteDuMemeEmpruntNeCreePasDeDoublon(): void
    {
        $adherent = new Adherent();
        $emprunt = new Emprunt();

        $adherent->addEmprunt($emprunt);
        $adherent->addEmprunt($emprunt);

        self::assertCount(1, $adherent->getEmprunts());
    }

    public function testSuppressionEmpruntRetireEmpruntDeLaCollection(): void
    {
        $adherent = new Adherent();
        $emprunt = new Emprunt();

        $adherent->addEmprunt($emprunt);
        $resultat = $adherent->removeEmprunt($emprunt);

        self::assertSame($adherent, $resultat);
        self::assertCount(0, $adherent->getEmprunts());
        self::assertFalse($adherent->getEmprunts()->contains($emprunt));
    }

    public function testDateInscriptionEstDeTypeDateTimeImmutable(): void
    {
        $adherent = new Adherent();
        $date = new DateTimeImmutable('2026-11-29');

        $adherent->setDateInscription($date);

        self::assertInstanceOf(
            DateTimeImmutable::class,
            $adherent->getDateInscription()
        );
    }
}
