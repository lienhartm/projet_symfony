<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\UserType;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\Attribute\IsCsrfTokenValid;
use Symfony\Component\Form\FormError;

#[Route('/utilisateurs')]
class UserController extends AbstractController
{
    #[Route('/', name: 'app_user_index', methods: ['GET'])]
    public function index(UserRepository $userRepository): Response
    {
        return $this->render('user/index.html.twig', [
            'utilisateurs' => $userRepository->findBy([], ['nom' => 'ASC']),
        ]);
    }

    #[Route('/nouveau', name: 'app_user_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        $utilisateur = new User();

        $form = $this->createForm(UserType::class, $utilisateur, [
            'creation' => true,
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = $form->get('plainPassword')->getData();

            if (!is_string($plainPassword) || trim($plainPassword) === '') {
                $form->get('plainPassword')->addError(
                    new FormError('Le mot de passe est obligatoire.')
                );
            } else {
                $utilisateur->setPassword(
                    $passwordHasher->hashPassword($utilisateur, $plainPassword)
                );

                $entityManager->persist($utilisateur);
                $entityManager->flush();

                $this->addFlash('success', 'Le compte a été créé avec succès.');

                return $this->redirectToRoute('app_user_index');
            }
        }

        return $this->render('user/new.html.twig', [
            'utilisateur' => $utilisateur,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/modifier', name: 'app_user_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(
        User $utilisateur,
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        UserRepository $userRepository
    ): Response {
        // Vérifier le nombre d'administrateurs avant la modification.
        $administrateurs = array_filter(
            $userRepository->findAll(),
            fn (User $user) => in_array('ROLE_ADMIN', $user->getRoles(), true)
        );

        $nombreAdministrateurs = count($administrateurs);

        // Mémoriser le rôle initial du compte.
        $estAdministrateur = in_array('ROLE_ADMIN', $utilisateur->getRoles(), true);
        
        $estCompteConnecte = $this->getUser() instanceof User
            && $this->getUser()->getId() === $utilisateur->getId();
            
        $form = $this->createForm(UserType::class, $utilisateur);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            $rolesApresModification = $utilisateur->getRoles();

            // Empêcher le retrait du dernier rôle administrateur.
            if (
                $estAdministrateur
                && !in_array('ROLE_ADMIN', $rolesApresModification, true)
                && ($nombreAdministrateurs <= 1 || $estCompteConnecte)
            ) {
                $form->get('roles')->addError(
                    new FormError(
                        $estCompteConnecte
                            ? 'Vous ne pouvez pas retirer votre propre rôle Administrateur.'
                            : 'Impossible de retirer le rôle Administrateur : ce compte est le dernier administrateur.'
                    )
                );
            } else {
                $plainPassword = $form->get('plainPassword')->getData();

                if (is_string($plainPassword) && trim($plainPassword) !== '') {
                    $utilisateur->setPassword(
                        $passwordHasher->hashPassword($utilisateur, $plainPassword)
                    );
                }

                $entityManager->flush();

                $this->addFlash('success', 'Le compte a été modifié avec succès.');

                return $this->redirectToRoute('app_user_index');
            }
        }

        return $this->render('user/edit.html.twig', [
            'utilisateur' => $utilisateur,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'app_user_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(
        User $utilisateur,
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager
    ): Response {
        if ($this->isCsrfTokenValid(
            'delete'.$utilisateur->getId(),
            $request->getPayload()->getString('_token')
        )) {
            $estCompteConnecte = $this->getUser() instanceof User
                && $this->getUser()->getId() === $utilisateur->getId();

            if ($estCompteConnecte) {
                $this->addFlash(
                    'danger',
                    'Vous ne pouvez pas supprimer votre propre compte.'
                );

                return $this->redirectToRoute('app_user_index');
            }
            if (in_array('ROLE_ADMIN', $utilisateur->getRoles(), true)) {
                $administrateurs = array_filter(
                    $userRepository->findAll(),
                    fn (User $user) => in_array('ROLE_ADMIN', $user->getRoles(), true)
                );

                if (count($administrateurs) <= 1) {
                    $this->addFlash(
                        'danger',
                        'Impossible de supprimer le dernier administrateur.'
                    );

                    return $this->redirectToRoute('app_user_index');
                }
            }

            $entityManager->remove($utilisateur);
            $entityManager->flush();

            $this->addFlash('success', 'Le compte a été supprimé.');
        }

        return $this->redirectToRoute('app_user_index');
    }
}
