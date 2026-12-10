<?php

namespace App\Form;

use App\Entity\Pret;
use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Formulaire de prêt : seuls l'emprunteur et la date de retour prévue sont
 * demandés. Le matériel et la date de début sont fixés par le contrôleur.
 */
class PretType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('emprunteur', EntityType::class, [
                'label' => 'Emprunteur',
                'class' => User::class,
                'choice_label' => 'email',
                'placeholder' => 'Choisir un emprunteur',
                // Liste triée par adresse pour s'y retrouver
                'query_builder' => fn (UserRepository $repo) => $repo->createQueryBuilder('u')->orderBy('u.email', 'ASC'),
            ])
            ->add('dateRetourPrevue', DateType::class, [
                'label' => 'Date de retour prévue',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Pret::class,
        ]);
    }
}
