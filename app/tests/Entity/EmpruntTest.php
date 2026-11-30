<?php

namespace App\Tests\Entity;

use App\Entity\Adherent;
use App\Entity\Emprunt;
use App\Entity\Livre;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class EmpruntTest extends TestCase
{
    private ValidatorInterface $validator;

    protected function setUp(): void
    {
        $this->validator = Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator();
    }

    public function testEmpruntEstInitialiseCorrectement(): void
    {
        $emprunt = new Emprunt();

        self::assertNull($emprunt->getId());
        self::assertNull($emprunt->getDateEmprunt());
        self::assertNull($emprunt->getDateRetourPrevue());
        self::assertNull($emprunt->getDateRetourEffective());
        self::assertNull($emprunt->getLivre());
        self::assertNull($emprunt->getAdherent());
    }

    public function testDatesPeuventEtreDefinies(): void
    {
        $emprunt = new Emprunt();

        $dateEmprunt = new DateTimeImmutable('2026-11-29 10:00:00');
        $dateRetour = new DateTimeImmutable('2026-12-29');

        $resultatEmprunt = $emprunt->setDateEmprunt($dateEmprunt);
        $resultatRetour = $emprunt->setDateRetourPrevue($dateRetour);

        self::assertSame($emprunt, $resultatEmprunt);
        self::assertSame($emprunt, $resultatRetour);
        self::assertSame($dateEmprunt, $emprunt->getDateEmprunt());
        self::assertSame($dateRetour, $emprunt->getDateRetourPrevue());
    }

    public function testDateRetourEffectivePeutEtreNulle(): void
    {
        $emprunt = new Emprunt();

        $emprunt->setDateRetourEffective(
            new DateTimeImmutable('2026-12-15')
        );

        $resultat = $emprunt->setDateRetourEffective(null);

        self::assertSame($emprunt, $resultat);
        self::assertNull($emprunt->getDateRetourEffective());
    }

    public function testLivrePeutEtreAssocie(): void
    {
        $emprunt = new Emprunt();
        $livre = new Livre();

        $resultat = $emprunt->setLivre($livre);

        self::assertSame($emprunt, $resultat);
        self::assertSame($livre, $emprunt->getLivre());
    }

    public function testAdherentPeutEtreAssocie(): void
    {
        $emprunt = new Emprunt();
        $adherent = new Adherent();

        $resultat = $emprunt->setAdherent($adherent);

        self::assertSame($emprunt, $resultat);
        self::assertSame($adherent, $emprunt->getAdherent());
    }

    public function testDatesCoherentesSontAcceptees(): void
    {
        $emprunt = new Emprunt();

        $emprunt
            ->setDateEmprunt(new DateTimeImmutable('2026-11-29'))
            ->setDateRetourPrevue(new DateTimeImmutable('2026-12-29'))
            ->setDateRetourEffective(new DateTimeImmutable('2026-12-20'))
            ->setLivre(new Livre())
            ->setAdherent(new Adherent());

        $violations = $this->validator->validate($emprunt);

        self::assertCount(0, $violations);
    }

    public function testDateRetourPrevueIdentiqueDateEmpruntEstRefusee(): void
    {
        $emprunt = new Emprunt();

        $emprunt
            ->setDateEmprunt(new DateTimeImmutable('2026-11-29 09:00:00'))
            ->setDateRetourPrevue(new DateTimeImmutable('2026-11-29 18:00:00'))
            ->setLivre(new Livre())
            ->setAdherent(new Adherent());

        $violations = $this->validator->validate($emprunt);

        self::assertCount(1, $violations);
        self::assertSame('dateRetourPrevue', $violations[0]->getPropertyPath());
        self::assertSame(
            'La date de retour prévue doit être postérieure à la date d’emprunt.',
            $violations[0]->getMessage()
        );
    }

    public function testDateRetourPrevueAnterieureDateEmpruntEstRefusee(): void
    {
        $emprunt = new Emprunt();

        $emprunt
            ->setDateEmprunt(new DateTimeImmutable('2026-12-15'))
            ->setDateRetourPrevue(new DateTimeImmutable('2026-12-14'))
            ->setLivre(new Livre())
            ->setAdherent(new Adherent());

        $violations = $this->validator->validate($emprunt);

        self::assertCount(1, $violations);
        self::assertSame('dateRetourPrevue', $violations[0]->getPropertyPath());
    }

    public function testDateRetourEffectiveAnterieureDateEmpruntEstRefusee(): void
    {
        $emprunt = new Emprunt();

        $emprunt
            ->setDateEmprunt(new DateTimeImmutable('2026-11-29'))
            ->setDateRetourPrevue(new DateTimeImmutable('2026-12-29'))
            ->setDateRetourEffective(new DateTimeImmutable('2026-11-28'))
            ->setLivre(new Livre())
            ->setAdherent(new Adherent());

        $violations = $this->validator->validate($emprunt);

        self::assertCount(1, $violations);
        self::assertSame('dateRetourEffective', $violations[0]->getPropertyPath());
        self::assertSame(
            'La date de retour effective ne peut pas précéder la date d’emprunt.',
            $violations[0]->getMessage()
        );
    }

    public function testDateRetourEffectiveIdentiqueDateEmpruntEstAcceptee(): void
    {
        $emprunt = new Emprunt();

        $emprunt
            ->setDateEmprunt(new DateTimeImmutable('2026-11-29'))
            ->setDateRetourPrevue(new DateTimeImmutable('2026-12-29'))
            ->setDateRetourEffective(new DateTimeImmutable('2026-11-29'))
            ->setLivre(new Livre())
            ->setAdherent(new Adherent());

        $violations = $this->validator->validate($emprunt);

        self::assertCount(0, $violations);
    }

    public function testChampsObligatoiresSontVerifies(): void
    {
        $emprunt = new Emprunt();

        $violations = $this->validator->validate($emprunt);

        self::assertCount(4, $violations);

        $champsEnErreur = [];

        foreach ($violations as $violation) {
            $champsEnErreur[] = $violation->getPropertyPath();
        }

        self::assertContains('dateEmprunt', $champsEnErreur);
        self::assertContains('dateRetourPrevue', $champsEnErreur);
        self::assertContains('livre', $champsEnErreur);
        self::assertContains('adherent', $champsEnErreur);
    }
}
