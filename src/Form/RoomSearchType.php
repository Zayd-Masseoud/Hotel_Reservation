<?php
namespace App\Form;

use App\Entity\Category;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\SearchType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** Formulaire de recherche en GET : lecture seule, donc pas besoin de jeton CSRF. */
class RoomSearchType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $date = ['widget' => 'single_text', 'input' => 'datetime_immutable', 'required' => false];
        $builder
            ->add('q', SearchType::class, ['label' => 'Mot-clé', 'required' => false])
            ->add('category', EntityType::class, ['class' => Category::class, 'choice_label' => 'name', 'label' => 'Catégorie', 'required' => false, 'placeholder' => 'Toutes'])
            ->add('maxPrice', IntegerType::class, ['label' => 'Prix max', 'required' => false, 'attr' => ['min' => 1]])
            ->add('guests', IntegerType::class, ['label' => 'Personnes', 'required' => false, 'attr' => ['min' => 1]])
            ->add('start', DateType::class, ['label' => 'Arrivée'] + $date)
            ->add('end', DateType::class, ['label' => 'Départ'] + $date);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['method' => 'GET', 'csrf_protection' => false]);
    }

    public function getBlockPrefix(): string { return ''; }
}
