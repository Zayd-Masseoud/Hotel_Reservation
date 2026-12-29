<?php
namespace App\Form;

use App\Entity\Reservation;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** Côté client : ni prix, ni statut, ni client dans le formulaire, donc impossibles à falsifier. */
class BookingType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $date = ['widget' => 'single_text', 'input' => 'datetime_immutable', 'attr' => ['min' => date('Y-m-d')]];
        $builder
            ->add('startDate', DateType::class, ['label' => 'Arrivée'] + $date)
            ->add('endDate', DateType::class, ['label' => 'Départ'] + $date)
            ->add('guests', IntegerType::class, ['label' => 'Personnes', 'attr' => ['min' => 1]]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Reservation::class, 'validation_groups' => ['Default', 'booking']]);
    }
}
