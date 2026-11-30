<?php

namespace App\Tests\Entity;

use App\Entity\User;
use PHPUnit\Framework\TestCase;

class UserTest extends TestCase
{
    public function testUtilisateurEstInitialiseCorrectement(): void
    {
        $user = new User();

        self::assertNull($user->getId());
        self::assertNull($user->getEmail());
        self::assertSame('', $user->getUserIdentifier());
        self::assertSame(['ROLE_USER'], $user->getRoles());
        self::assertNull($user->getPassword());
        self::assertNull($user->getNom());
        self::assertNull($user->getPrenom());
    }

    public function testEmailEstNormalise(): void
    {
        $user = new User();

        $resultat = $user->setEmail('  ADMIN@BIBLIOTHEQUE.LOCAL  ');

        self::assertSame($user, $resultat);
        self::assertSame(
            'admin@bibliotheque.local',
            $user->getEmail()
        );
    }

    public function testIdentifiantUtilisateurCorrespondALEmail(): void
    {
        $user = new User();
        $user->setEmail('admin@bibliotheque.local');

        self::assertSame(
            'admin@bibliotheque.local',
            $user->getUserIdentifier()
        );
    }

    public function testRoleUtilisateurEstAjouteAutomatiquement(): void
    {
        $user = new User();

        $user->setRoles(['ROLE_ADMIN']);

        self::assertSame(
            ['ROLE_ADMIN', 'ROLE_USER'],
            $user->getRoles()
        );
    }

    public function testRoleUtilisateurNEstPasDuplique(): void
    {
        $user = new User();

        $user->setRoles(['ROLE_USER', 'ROLE_ADMIN']);

        self::assertSame(
            ['ROLE_USER', 'ROLE_ADMIN'],
            $user->getRoles()
        );
    }

    public function testRolesPeuventEtreModifies(): void
    {
        $user = new User();

        $resultat = $user->setRoles(['ROLE_ADMIN']);

        self::assertSame($user, $resultat);
        self::assertSame(
            ['ROLE_ADMIN', 'ROLE_USER'],
            $user->getRoles()
        );
    }

    public function testMotDePassePeutEtreDefiniEtRecupere(): void
    {
        $user = new User();

        $resultat = $user->setPassword('hash_securise');

        self::assertSame($user, $resultat);
        self::assertSame('hash_securise', $user->getPassword());
    }

    public function testNomPeutEtreDefini(): void
    {
        $user = new User();

        $resultat = $user->setNom('Dupont');

        self::assertSame($user, $resultat);
        self::assertSame('Dupont', $user->getNom());
    }

    public function testPrenomPeutEtreDefini(): void
    {
        $user = new User();

        $resultat = $user->setPrenom('Jean');

        self::assertSame($user, $resultat);
        self::assertSame('Jean', $user->getPrenom());
    }

    public function testSerialisationNeConservePasLeHashOriginal(): void
    {
        $user = new User();
        $user->setEmail('admin@bibliotheque.local');
        $user->setPassword('hash_securise');

        $donnees = $user->__serialize();

        self::assertNotSame(
            'hash_securise',
            $donnees["\0" . User::class . "\0password"]
        );

        self::assertSame(
            hash('crc32c', 'hash_securise'),
            $donnees["\0" . User::class . "\0password"]
        );
    }
}
