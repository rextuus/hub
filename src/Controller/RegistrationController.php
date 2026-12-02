<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use App\Security\UserAuthenticator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Selbst-Registrierung normaler Benutzer (ROLE_USER), geschützt durch einen gemeinsamen Einladungscode aus der
 * Umgebung (REGISTRATION_CODE). Ist er leer, ist die Registrierung geschlossen. Keine Bestätigungsmail: Der Hub
 * verschickt keine Mails (MAILER_DSN=null://null).
 */
final class RegistrationController extends AbstractController
{
    public function __construct(
        #[Autowire('%env(default::REGISTRATION_CODE)%')]
        private readonly ?string $registrationCode,
    ) {
    }

    public function isOpen(): bool
    {
        return '' !== trim((string) $this->registrationCode);
    }

    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        UserPasswordHasherInterface $hasher,
        EntityManagerInterface $em,
        Security $security,
        ClockInterface $clock,
    ): Response {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_landing_page');
        }
        if (!$this->isOpen()) {
            return $this->render('security/register_closed.html.twig', [], new Response(status: Response::HTTP_NOT_FOUND));
        }

        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            $code = (string) $form->get('inviteCode')->getData();
            if ('' !== $code && !hash_equals(trim((string) $this->registrationCode), trim($code))) {
                $form->get('inviteCode')->addError(new FormError('Der Einladungscode stimmt nicht.'));
            }
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $user->setRoles([]);
            $user->setCreatedAt($clock->now());
            $user->setPassword($hasher->hashPassword($user, (string) $form->get('plainPassword')->getData()));
            $em->persist($user);
            $em->flush();

            $security->login($user, UserAuthenticator::class, 'main');

            return $this->redirectToRoute('app_landing_page');
        }

        return $this->render('security/register.html.twig', [
            'form' => $form,
        ], new Response(status: $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }
}
