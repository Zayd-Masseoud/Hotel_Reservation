<?php
namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

/** Utilisé pour l'inscription, le profil et la gestion des clients par l'admin. */
class UserType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $rules = [new Length(min: 8, max: 128, minMessage: 'Au moins {{ limit }} caractères.')];
        if ($options['password_required']) {
            $rules[] = new NotBlank(message: 'Le mot de passe est obligatoire.');
        }
        $builder
            ->add('fullName', TextType::class, ['label' => 'Nom complet'])
            ->add('email', EmailType::class, ['label' => 'E-mail'])
            ->add('phone', TelType::class, ['label' => 'Téléphone', 'required' => false])
            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'mapped' => false,
                'required' => $options['password_required'],
                'invalid_message' => 'Les deux mots de passe sont différents.',
                'first_options' => ['label' => $options['password_required'] ? 'Mot de passe (8 caractères min.)' : 'Nouveau mot de passe (laisser vide pour garder)', 'attr' => ['autocomplete' => 'new-password']],
                'second_options' => ['label' => 'Confirmer le mot de passe', 'attr' => ['autocomplete' => 'new-password']],
                'constraints' => $rules,
            ]);
        if ($options['admin']) {
            $builder->add('active', CheckboxType::class, ['label' => 'Compte actif', 'required' => false]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => User::class, 'password_required' => false, 'admin' => false]);
    }
}
