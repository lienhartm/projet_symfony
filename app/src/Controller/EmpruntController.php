<?php

namespace App\Controller;

use App\Entity\Emprunt;
use App\Form\EmpruntType;
use App\Repository\EmpruntRepository;
use App\Service\EmpruntService;
use DomainException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/emprunts')]
class EmpruntController extends AbstractController
{
    /**
     * Liste des emprunts en cours.
     */
    #[Route('/', name: 'app_emprunt_index', methods: ['GET'])]
    public function index(
        EmpruntRepository $empruntRepository
    ): Response {
        return $this->render('emprunt/index.html.twig', [
            'emprunts' => $empruntRepository->findEnCours(),
        ]);
    }

    /**
     * Création d'un emprunt.
     */
    #[Route('/nouveau', name: 'app_emprunt_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EmpruntService $empruntService
    ): Response {
        $emprunt = new Emprunt();

        // Initialisation nécessaire avant la validation du formulaire.
        $emprunt->setDateEmprunt(new \DateTimeImmutable());

        $form = $this->createForm(EmpruntType::class, $emprunt);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $empruntService->creerEmprunt(
                    $emprunt->getLivre(),
                    $emprunt->getAdherent(),
                    $emprunt->getDateRetourPrevue()
                );

                $this->addFlash(
                    'success',
                    'L’emprunt a été enregistré avec succès.'
                );

                return $this->redirectToRoute('app_emprunt_index');

            } catch (DomainException $exception) {
                $this->addFlash('danger', $exception->getMessage());
            }
        }

        return $this->render('emprunt/new.html.twig', [
            'form' => $form,
        ]);
    }

    /**
     * Affiche la fiche détaillée d'un emprunt.
     */
    #[Route('/{id}', name: 'app_emprunt_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Emprunt $emprunt): Response
    {
        return $this->render('emprunt/show.html.twig', [
            'emprunt' => $emprunt,
        ]);
    }

    /**
     * Enregistrement du retour d'un livre.
     */
    #[Route('/{id}/retour', name: 'app_emprunt_retour', methods: ['POST'])]
    public function retour(
        Emprunt $emprunt,
        Request $request,
        EmpruntService $empruntService
    ): Response {
        // Vérification du jeton CSRF.
        if (!$this->isCsrfTokenValid(
            'retour' . $emprunt->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Jeton de sécurité invalide.'
            );
        }

        try {
            $empruntService->enregistrerRetour($emprunt);

            $this->addFlash(
                'success',
                'Le retour du livre a été enregistré avec succès.'
            );

        } catch (DomainException $exception) {
            $this->addFlash('danger', $exception->getMessage());
        }

        return $this->redirectToRoute('app_emprunt_index');
    }

    /**
     * Affiche l'historique complet des emprunts.
     */
    #[Route('/historique', name: 'app_emprunt_historique', methods: ['GET'])]
    public function historique(
        EmpruntRepository $empruntRepository
    ): Response {
        return $this->render('emprunt/historique.html.twig', [
            'emprunts' => $empruntRepository->findBy(
                [],
                ['dateEmprunt' => 'DESC']
            ),
        ]);
    }
}
