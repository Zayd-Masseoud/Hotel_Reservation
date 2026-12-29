<?php
namespace App\Form;

use App\Entity\Reservation;
use App\Entity\Room;
use App\Entity\User;
use App\Enum\ReservationStatus;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotNull;

class AdminReservationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $date = ['widget' => 'single_text', 'input' => 'datetime_immutable'];
        $builder
            ->add('client', EntityType::class, ['class' => User::class, 'choice_label' => 'fullName', 'label' => 'Client', 'placeholder' => 'Choisir...', 'constraints' => [new NotNull()]])
            ->add('room', EntityType::class, ['class' => Room::class, 'choice_label' => 'title', 'label' => 'Chambre', 'placeholder' => 'Choisir...'])
            ->add('startDate', DateType::class, ['label' => 'Arrivée'] + $date)
            ->add('endDate', DateType::class, ['label' => 'Départ'] + $date)
            ->add('guests', IntegerType::class, ['label' => 'Personnes', 'attr' => ['min' => 1]])
            ->add('status', EnumType::class, ['class' => ReservationStatus::class, 'choice_label' => fn (ReservationStatus $s) => $s->label(), 'label' => 'Statut']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Reservation::class]);
    }
}
