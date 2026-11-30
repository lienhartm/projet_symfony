<?php

namespace App\Controller;

use App\Entity\Livre;
use App\Form\LivreType;
use App\Repository\LivreRepository;
use App\Repository\EmpruntRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/livres')]
class LivreController extends AbstractController
{
    /**
     * Liste et recherche des livres
     */
    #[Route('/', name: 'app_livre_index', methods: ['GET'])]
    public function index(
        Request $request,
        LivreRepository $livreRepository,
        \App\Repository\CategorieRepository $categorieRepository
    ): Response {
        $terme = trim($request->query->get('recherche', ''));

        $categorieId = $request->query->get('categorie');

        $categorieId = ($categorieId !== null && $categorieId !== '')
            ? (int) $categorieId
            : null;

        return $this->render('livre/index.html.twig', [
            'livres' => $livreRepository->rechercher(
                $terme !== '' ? $terme : null,
                $categorieId
            ),
            'categories' => $categorieRepository->findBy(
                [],
                ['nom' => 'ASC']
            ),
            'recherche' => $terme,
            'categorieSelectionnee' => $categorieId,
        ]);
    }

    /**
     * Ajouter un livre
     */
    #[Route('/nouveau', name: 'app_livre_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $livre = new Livre();

        $form = $this->createForm(LivreType::class, $livre);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($livre);
            $entityManager->flush();

            $this->addFlash(
                'success',
                'Le livre a été ajouté avec succès.'
            );

            return $this->redirectToRoute('app_livre_index');
        }

        return $this->render('livre/new.html.twig', [
            'livre' => $livre,
            'form' => $form,
        ]);
    }

    /**
     * Modifier un livre
     */
    #[Route('/{id}/modifier', name: 'app_livre_edit', methods: ['GET', 'POST'])]
    public function edit(
        Livre $livre,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $form = $this->createForm(LivreType::class, $livre);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash(
                'success',
                'Le livre a été modifié avec succès.'
            );

            return $this->redirectToRoute('app_livre_index');
        }

        return $this->render('livre/edit.html.twig', [
            'livre' => $livre,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_livre_show', methods: ['GET'])]
    public function show(
        Livre $livre,
        EmpruntRepository $empruntRepository
    ): Response {
        return $this->render('livre/show.html.twig', [
            'livre' => $livre,
            'historiqueEmprunts' => $empruntRepository->findHistoriqueLivre($livre),
            'empruntEnCours' => $empruntRepository->hasEmpruntEnCoursPourLivre($livre),
        ]);
    }

    /**
     * Supprimer un livre
     */
    #[Route('/{id}/supprimer', name: 'app_livre_delete', methods: ['POST'])]
    public function delete(
        Livre $livre,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        // Vérification du jeton CSRF
        if (!$this->isCsrfTokenValid(
            'delete' . $livre->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Jeton de sécurité invalide.'
            );
        }

        // Protection de l'historique des emprunts
        if (!$livre->getEmprunts()->isEmpty()) {
            $this->addFlash(
                'danger',
                'Impossible de supprimer ce livre : il possède un historique d’emprunts.'
            );

            return $this->redirectToRoute('app_livre_index');
        }

        $entityManager->remove($livre);
        $entityManager->flush();

        $this->addFlash(
            'success',
            'Le livre a été supprimé avec succès.'
        );

        return $this->redirectToRoute('app_livre_index');
    }
}
