<?php

namespace App\Controller;

use App\Entity\Adherent;
use App\Form\AdherentType;
use App\Repository\AdherentRepository;
use App\Repository\EmpruntRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/adherents')]
class AdherentController extends AbstractController
{
    /**
     * Liste et recherche des adhérents
     */
    #[Route('/', name: 'app_adherent_index', methods: ['GET'])]
    public function index(
        Request $request,
        AdherentRepository $adherentRepository
    ): Response {
        $terme = trim($request->query->get('recherche', ''));

        return $this->render('adherent/index.html.twig', [
            'adherents' => $adherentRepository->rechercher(
                $terme !== '' ? $terme : null
            ),
            'recherche' => $terme,
        ]);
    }

    /**
     * Ajouter un adhérent
     */
    #[Route('/nouveau', name: 'app_adherent_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $adherent = new Adherent();

        $adherent->setDateInscription(new \DateTimeImmutable());

        $form = $this->createForm(AdherentType::class, $adherent);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($adherent);
            $entityManager->flush();

            $this->addFlash(
                'success',
                'L’adhérent a été ajouté avec succès.'
            );

            return $this->redirectToRoute('app_adherent_index');
        }

        return $this->render('adherent/new.html.twig', [
            'adherent' => $adherent,
            'form' => $form,
        ]);
    }

    /**
     * Consulter la fiche détaillée d'un adhérent.
     */
    #[Route('/{id}', name: 'app_adherent_show', methods: ['GET'])]
    public function show(
        Adherent $adherent,
        EmpruntRepository $empruntRepository
    ): Response {
        return $this->render('adherent/show.html.twig', [
            'adherent' => $adherent,
            'historiqueEmprunts' => $empruntRepository->findHistoriqueAdherent($adherent),
            'nombreEmpruntsEnCours' => $empruntRepository->countEnCoursPourAdherent($adherent),
            'nombreEmpruntsEnRetard' => $empruntRepository->countEnRetardPourAdherent($adherent),
        ]);
    }

    /**
     * Modifier un adhérent
     */
    #[Route('/{id}/modifier', name: 'app_adherent_edit', methods: ['GET', 'POST'])]
    public function edit(
        Adherent $adherent,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $form = $this->createForm(AdherentType::class, $adherent);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash(
                'success',
                'L’adhérent a été modifié avec succès.'
            );

            return $this->redirectToRoute('app_adherent_index');
        }

        return $this->render('adherent/edit.html.twig', [
            'adherent' => $adherent,
            'form' => $form,
        ]);
    }

    /**
     * Supprimer un adhérent
     */
    #[Route('/{id}/supprimer', name: 'app_adherent_delete', methods: ['POST'])]
    public function delete(
        Adherent $adherent,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid(
            'delete' . $adherent->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Jeton de sécurité invalide.'
            );
        }

        if (!$adherent->getEmprunts()->isEmpty()) {
            $this->addFlash(
                'danger',
                'Impossible de supprimer cet adhérent : il possède un historique d’emprunts.'
            );

            return $this->redirectToRoute('app_adherent_index');
        }

        $entityManager->remove($adherent);
        $entityManager->flush();

        $this->addFlash(
            'success',
            'L’adhérent a été supprimé avec succès.'
        );

        return $this->redirectToRoute('app_adherent_index');
    }
}
