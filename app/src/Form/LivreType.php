<?php

namespace App\Form;

use App\Entity\Categorie;
use App\Entity\Livre;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class LivreType extends AbstractType
{
    public function buildForm(
        FormBuilderInterface $builder,
        array $options
    ): void {
        $builder
            ->add('titre', TextType::class, [
                'label' => 'Titre du livre',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Saisir le titre du livre',
                ],
            ])

            ->add('auteur', TextType::class, [
                'label' => 'Auteur',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Nom de l’auteur',
                ],
            ])

            ->add('isbn', TextType::class, [
                'label' => 'ISBN',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Exemple : 9782070368228',
                    'maxlength' => 20,
                    'autocomplete' => 'off',
                ],
            ])

            ->add('anneePublication', IntegerType::class, [
                'label' => 'Année de publication',
                'required' => false,
                'empty_data' => null,
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Exemple : 2024',
                    'min' => 1000,
                    'max' => 2100,
                ],
            ])

            ->add('categorie', EntityType::class, [
                'class' => Categorie::class,
                'choice_label' => 'nom',
                'placeholder' => 'Sélectionner une catégorie',
                'label' => 'Catégorie',
                'attr' => [
                    'class' => 'form-select',
                ],
            ])

            ->add('submit', SubmitType::class, [
                'label' => 'Enregistrer le livre',
                'attr' => [
                    'class' => 'btn btn-library mt-3',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Livre::class,
        ]);
    }
}
