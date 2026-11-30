<?php

namespace App\Service;

use App\Entity\Adherent;
use App\Entity\Emprunt;
use App\Entity\Livre;
use App\Repository\EmpruntRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use DomainException;

class EmpruntService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private EmpruntRepository $empruntRepository
    ) {
    }

    /**
     * Crée un emprunt après vérification de la disponibilité du livre.
     *
     * Le verrouillage pessimiste empêche deux transactions concurrentes
     * d'emprunter simultanément le même livre.
     */
    public function creerEmprunt(
        Livre $livre,
        Adherent $adherent,
        \DateTimeImmutable $dateRetourPrevue
    ): Emprunt {
        return $this->entityManager->getConnection()->transactional(
            function () use ($livre, $adherent, $dateRetourPrevue): Emprunt {

                $this->entityManager->lock(
                    $livre,
                    LockMode::PESSIMISTIC_WRITE
                );

                if ($this->empruntRepository->hasEmpruntEnCoursPourLivre($livre)) {
                    throw new DomainException(
                        'Ce livre est déjà emprunté et n’est plus disponible.'
                    );
                }

                $aujourdHui = new \DateTimeImmutable('today');

                if ($dateRetourPrevue <= $aujourdHui) {
                    throw new DomainException(
                        'La date de retour prévue doit être postérieure à aujourd’hui.'
                    );
                }

                $emprunt = new Emprunt();

                $emprunt
                    ->setLivre($livre)
                    ->setAdherent($adherent)
                    ->setDateEmprunt(new \DateTimeImmutable())
                    ->setDateRetourPrevue($dateRetourPrevue)
                    ->setDateRetourEffective(null);

                $this->entityManager->persist($emprunt);
                $this->entityManager->flush();

                return $emprunt;
            }
        );
    }

    /**
     * Enregistre le retour d'un livre.
     */
    public function enregistrerRetour(Emprunt $emprunt): void
    {
        $this->entityManager->getConnection()->transactional(
            function () use ($emprunt): void {

                $this->entityManager->lock(
                    $emprunt,
                    LockMode::PESSIMISTIC_WRITE
                );

                if ($emprunt->getDateRetourEffective() !== null) {
                    throw new DomainException(
                        'Ce livre a déjà été retourné.'
                    );
                }

                $emprunt->setDateRetourEffective(
                    new \DateTimeImmutable('today')
                );

                $this->entityManager->flush();
            }
        );
    }
}
