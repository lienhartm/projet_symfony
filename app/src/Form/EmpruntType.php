<?php

namespace App\Form;

use App\Entity\Adherent;
use App\Entity\Emprunt;
use App\Entity\Livre;
use App\Repository\LivreRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use SortDirection;

class EmpruntType extends AbstractType
{
    public function buildForm(
        FormBuilderInterface $builder,
        array $options
    ): void {
        $builder

            ->add('livre', EntityType::class, [
                'class' => Livre::class,
                'choice_label' => 'titre',
                'label' => 'Livre à emprunter',
                'placeholder' => 'Sélectionner un livre disponible',

                // Ne proposer que les livres sans emprunt en cours.
                'query_builder' => function (LivreRepository $repository) {
                    return $repository->createQueryBuilder('l')
                        ->andWhere(
                            'NOT EXISTS (
                                SELECT e.id
                                FROM App\Entity\Emprunt e
                                WHERE e.livre = l
                                AND e.dateRetourEffective IS NULL
                            )'
                        )
                        ->orderBy('l.titre', SortDirection::Ascending);
                },

                'attr' => [
                    'class' => 'form-select',
                ],
            ])

            ->add('adherent', EntityType::class, [
                'class' => Adherent::class,
                'choice_label' => function (Adherent $adherent): string {
                    return $adherent->getNumeroAdherent()
                        . ' - '
                        . $adherent->getNom()
                        . ' '
                        . $adherent->getPrenom();
                },
                'label' => 'Adhérent',
                'placeholder' => 'Sélectionner un adhérent',
                'attr' => [
                    'class' => 'form-select',
                ],
            ])

            ->add('dateRetourPrevue', DateType::class, [
                'label' => 'Date de retour prévue',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'html5' => true,
                'constraints' => [
                    new Assert\GreaterThan(
                        value: 'today',
                        message: 'La date de retour prévue doit être postérieure à aujourd’hui.'
                    ),
                ],
                'attr' => [
                    'class' => 'form-control',
                    'min' => (new \DateTimeImmutable('tomorrow'))->format('Y-m-d'),
                ],
            ])

            ->add('submit', SubmitType::class, [
                'label' => 'Enregistrer l’emprunt',
                'attr' => [
                    'class' => 'btn btn-library mt-3',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Emprunt::class,
        ]);
    }
}
