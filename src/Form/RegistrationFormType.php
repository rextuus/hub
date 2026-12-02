<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/** Registrierung mit Einladungscode (geprüft im RegistrationController, nicht hier – der Code steht nur in der Umgebung). */
final class RegistrationFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('displayName', TextType::class, [
                'label' => 'Anzeigename',
                'help' => 'Sichtbar für andere, z. B. in der Rangliste. 2–40 Zeichen.',
                'constraints' => [new Assert\NotBlank(message: 'Bitte einen Namen angeben.')],
                'attr' => ['autocomplete' => 'nickname', 'maxlength' => 40],
            ])
            ->add('email', EmailType::class, [
                'label' => 'E-Mail',
                'help' => 'Nur zum Anmelden, wird niemandem angezeigt.',
                'attr' => ['autocomplete' => 'email'],
            ])
            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'mapped' => false,
                'invalid_message' => 'Die Passwörter stimmen nicht überein.',
                'first_options' => ['label' => 'Passwort', 'attr' => ['autocomplete' => 'new-password'], 'help' => 'Mindestens 10 Zeichen.'],
                'second_options' => ['label' => 'Passwort wiederholen', 'attr' => ['autocomplete' => 'new-password']],
                'constraints' => [
                    new Assert\NotBlank(message: 'Bitte ein Passwort angeben.'),
                    new Assert\Length(min: 10, max: 4096, minMessage: 'Das Passwort muss mindestens {{ limit }} Zeichen haben.'),
                ],
            ])
            ->add('inviteCode', PasswordType::class, [
                'label' => 'Einladungscode',
                'mapped' => false,
                'help' => 'Bekommst du vom Betreiber des Hubs.',
                'constraints' => [new Assert\NotBlank(message: 'Ohne Einladungscode geht es nicht.')],
                'attr' => ['autocomplete' => 'off'],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'csrf_token_id' => 'register',
        ]);
    }
}
