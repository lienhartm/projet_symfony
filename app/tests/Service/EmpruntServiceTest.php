<?php

namespace App\Tests\Service;

use App\Entity\Adherent;
use App\Entity\Emprunt;
use App\Entity\Livre;
use App\Repository\EmpruntRepository;
use App\Service\EmpruntService;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use DomainException;
use PHPUnit\Framework\TestCase;

class EmpruntServiceTest extends TestCase
{
    private EntityManagerInterface $entityManager;
    private EmpruntRepository $empruntRepository;
    private Connection $connection;
    private EmpruntService $service;

    protected function setUp(): void
    {
        $this->entityManager = $this->createMock(
            EntityManagerInterface::class
        );

        $this->empruntRepository = $this->createMock(
            EmpruntRepository::class
        );

        $this->connection = $this->createMock(Connection::class);

        $this->entityManager
            ->method('getConnection')
            ->willReturn($this->connection);

        $this->connection
            ->expects(self::once())
            ->method('transactional')
            ->willReturnCallback(
                static fn (callable $operation) => $operation()
            );

        $this->service = new EmpruntService(
            $this->entityManager,
            $this->empruntRepository
        );
    }

    public function testCreationEmpruntDisponible(): void
    {
        $livre = new Livre();
        $adherent = new Adherent();
        $dateRetour = new DateTimeImmutable('+7 days');

        $this->entityManager
            ->expects(self::once())
            ->method('lock')
            ->with($livre, LockMode::PESSIMISTIC_WRITE);

        $this->empruntRepository
            ->expects(self::once())
            ->method('hasEmpruntEnCoursPourLivre')
            ->with($livre)
            ->willReturn(false);

        $this->entityManager
            ->expects(self::once())
            ->method('persist')
            ->with(self::callback(
                fn ($emprunt) => $emprunt instanceof Emprunt
            ));

        $this->entityManager
            ->expects(self::once())
            ->method('flush');

        $emprunt = $this->service->creerEmprunt(
            $livre,
            $adherent,
            $dateRetour
        );

        self::assertInstanceOf(Emprunt::class, $emprunt);
        self::assertSame($livre, $emprunt->getLivre());
        self::assertSame($adherent, $emprunt->getAdherent());
        self::assertSame($dateRetour, $emprunt->getDateRetourPrevue());
        self::assertNull($emprunt->getDateRetourEffective());
        self::assertInstanceOf(
            DateTimeImmutable::class,
            $emprunt->getDateEmprunt()
        );
    }

    public function testCreationRefuseLivreDejaEmprunte(): void
    {
        $livre = new Livre();
        $adherent = new Adherent();

        $this->empruntRepository
            ->expects(self::once())
            ->method('hasEmpruntEnCoursPourLivre')
            ->with($livre)
            ->willReturn(true);

        $this->entityManager
            ->expects(self::never())
            ->method('persist');

        $this->entityManager
            ->expects(self::never())
            ->method('flush');

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage(
            'Ce livre est déjà emprunté et n’est plus disponible.'
        );

        $this->service->creerEmprunt(
            $livre,
            $adherent,
            new DateTimeImmutable('+7 days')
        );
    }

    public function testCreationRefuseDateRetourEgaleAujourdhui(): void
    {
        $livre = new Livre();
        $adherent = new Adherent();

        $this->empruntRepository
            ->expects(self::once())
            ->method('hasEmpruntEnCoursPourLivre')
            ->with($livre)
            ->willReturn(false);

        $this->entityManager
            ->expects(self::never())
            ->method('persist');

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage(
            'La date de retour prévue doit être postérieure à aujourd’hui.'
        );

        $this->service->creerEmprunt(
            $livre,
            $adherent,
            new DateTimeImmutable('today')
        );
    }

    public function testCreationRefuseDateRetourAnterieureAujourdhui(): void
    {
        $livre = new Livre();
        $adherent = new Adherent();

        $this->empruntRepository
            ->expects(self::once())
            ->method('hasEmpruntEnCoursPourLivre')
            ->willReturn(false);

        $this->entityManager
            ->expects(self::never())
            ->method('persist');

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage(
            'La date de retour prévue doit être postérieure à aujourd’hui.'
        );

        $this->service->creerEmprunt(
            $livre,
            $adherent,
            new DateTimeImmutable('yesterday')
        );
    }

    public function testEnregistrementRetour(): void
    {
        $emprunt = new Emprunt();

        $emprunt
            ->setDateEmprunt(new DateTimeImmutable('-7 days'))
            ->setDateRetourPrevue(new DateTimeImmutable('+7 days'));

        $this->empruntRepository
            ->expects(self::never())
            ->method('hasEmpruntEnCoursPourLivre');

        $this->entityManager
            ->expects(self::once())
            ->method('lock')
            ->with($emprunt, LockMode::PESSIMISTIC_WRITE);

        $this->entityManager
            ->expects(self::once())
            ->method('flush');

        $this->service->enregistrerRetour($emprunt);

        self::assertEquals(
            new DateTimeImmutable('today'),
            $emprunt->getDateRetourEffective()
        );
    }

    public function testRetourDejaEnregistreEstRefuse(): void
    {
        $emprunt = new Emprunt();

        $emprunt->setDateRetourEffective(
            new DateTimeImmutable('yesterday')
        );

        $this->empruntRepository
            ->expects(self::never())
            ->method('hasEmpruntEnCoursPourLivre');

        $this->entityManager
            ->expects(self::once())
            ->method('lock')
            ->with($emprunt, LockMode::PESSIMISTIC_WRITE);

        $this->entityManager
            ->expects(self::never())
            ->method('flush');

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage(
            'Ce livre a déjà été retourné.'
        );

        $this->service->enregistrerRetour($emprunt);
    }
}
