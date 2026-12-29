<?php
namespace App\Form;

use App\Entity\Category;
use App\Entity\Room;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\Validator\Constraints\NotNull;

class RoomType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $constraints = [new Image(
            maxSize: '2M',
            mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
            mimeTypesMessage: 'Seules les images JPG, PNG ou WebP sont acceptées.',
        )];
        if ($options['image_required']) {
            $constraints[] = new NotNull(message: 'Une photo est obligatoire.');
        }

        $builder
            ->add('title', TextType::class, ['label' => 'Titre'])
            ->add('category', EntityType::class, ['class' => Category::class, 'choice_label' => 'name', 'label' => 'Catégorie', 'placeholder' => 'Choisir...'])
            ->add('description', TextareaType::class, ['label' => 'Description', 'attr' => ['rows' => 4]])
            ->add('pricePerNight', IntegerType::class, ['label' => 'Prix par nuit (TND)', 'attr' => ['min' => 1]])
            ->add('capacity', IntegerType::class, ['label' => 'Capacité (personnes)', 'attr' => ['min' => 1, 'max' => 10]])
            ->add('imageFile', FileType::class, [
                'label' => 'Photo (JPG, PNG, WebP - 2 Mo max)',
                'mapped' => false,
                'required' => $options['image_required'],
                'constraints' => $constraints,
                'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
            ])
            ->add('available', CheckboxType::class, ['label' => 'Visible et réservable sur le site', 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Room::class, 'image_required' => false]);
    }
}
