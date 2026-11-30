<?php

namespace App\Controller;

use App\Repository\AdherentRepository;
use App\Repository\EmpruntRepository;
use App\Repository\LivreRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(
        LivreRepository $livreRepository,
        AdherentRepository $adherentRepository,
        EmpruntRepository $empruntRepository
    ): Response {
        return $this->render('home/index.html.twig', [
            'titre' => 'Tableau de bord administrateur',

            // Statistiques générales
            'nombreLivres' => $livreRepository->count(),
            'nombreAdherents' => $adherentRepository->count(),
            'nombreEmpruntsEnCours' => $empruntRepository->countEnCours(),
            'nombreEmpruntsEnRetard' => $empruntRepository->countEnRetard(),

            // Derniers emprunts
            'derniersEmprunts' => $empruntRepository->findDerniersEmprunts(),
        ]);
    }
}
