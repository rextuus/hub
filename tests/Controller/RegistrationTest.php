<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Registrierung mit Einladungscode (REGISTRATION_CODE=test-einladung in .env.test). */
final class RegistrationTest extends WebTestCase
{
    private KernelBrowser $client;
    private string $suffix;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->suffix = bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        foreach (self::getContainer()->get(UserRepository::class)->findBy(['email' => $this->email()]) as $user) {
            $em->remove($user);
        }
        $em->flush();
        parent::tearDown();
    }

    public function testRegistersWithValidCodeAndLogsIn(): void
    {
        $this->submit('test-einladung');

        self::assertResponseRedirects('/');
        $user = self::getContainer()->get(UserRepository::class)->findOneBy(['email' => $this->email()]);
        self::assertInstanceOf(User::class, $user);
        self::assertSame('Tester '.$this->suffix, $user->getDisplayName());
        self::assertSame(['ROLE_USER'], $user->getRoles());
        self::assertNotSame('ein-sicheres-passwort', $user->getPassword());
        self::assertNotNull($user->getCreatedAt());

        // Direkt angemeldet: Das Logo der Startseite führt zur Projektliste, /login leitet weiter
        $this->client->followRedirect();
        self::assertSelectorExists('a.wh-sidebar__logo[href="/projekte"]');
        $this->client->request('GET', '/login');
        self::assertResponseRedirects('/');
    }

    public function testRejectsWrongCode(): void
    {
        $this->submit('falsch');

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('form', 'Der Einladungscode stimmt nicht.');
        self::assertNull(self::getContainer()->get(UserRepository::class)->findOneBy(['email' => $this->email()]));
    }

    public function testRejectsTakenDisplayName(): void
    {
        $this->submit('test-einladung');
        $this->client->request('GET', '/logout');

        $this->client->request('GET', '/register');
        $this->client->submitForm('Registrieren', [
            'registration_form[displayName]' => 'Tester '.$this->suffix,
            'registration_form[email]' => 'anders-'.$this->email(),
            'registration_form[plainPassword][first]' => 'ein-sicheres-passwort',
            'registration_form[plainPassword][second]' => 'ein-sicheres-passwort',
            'registration_form[inviteCode]' => 'test-einladung',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('form', 'Dieser Name ist schon vergeben.');
    }

    public function testRegularUserIsNotSentToAdminAfterLogin(): void
    {
        $this->submit('test-einladung');
        $this->client->request('GET', '/logout');

        $this->client->request('GET', '/login');
        $this->client->submitForm('Anmelden', ['email' => $this->email(), 'password' => 'ein-sicheres-passwort']);

        self::assertResponseRedirects('/');
    }

    public function testClosedWithoutCode(): void
    {
        $controller = new \App\Controller\RegistrationController('  ');
        self::assertFalse($controller->isOpen());

        // Über den Container mit leerem Code: Seite „geschlossen“ mit 404, kein Formular, kein Link beim Login
        self::ensureKernelShutdown();
        $_SERVER['REGISTRATION_CODE'] = $_ENV['REGISTRATION_CODE'] = '';
        try {
            $client = self::createClient();
            $client->request('GET', '/register');
            self::assertResponseStatusCodeSame(404);
            self::assertSelectorTextContains('h1', 'Registrierung geschlossen');
            self::assertSelectorNotExists('form');

            $client->request('GET', '/login');
            self::assertSelectorNotExists('a[href="/register"]');
        } finally {
            $_SERVER['REGISTRATION_CODE'] = $_ENV['REGISTRATION_CODE'] = 'test-einladung';
        }
    }

    private function submit(string $code): void
    {
        $this->client->request('GET', '/register');
        self::assertResponseIsSuccessful();
        $this->client->submitForm('Registrieren', [
            'registration_form[displayName]' => 'Tester '.$this->suffix,
            'registration_form[email]' => $this->email(),
            'registration_form[plainPassword][first]' => 'ein-sicheres-passwort',
            'registration_form[plainPassword][second]' => 'ein-sicheres-passwort',
            'registration_form[inviteCode]' => $code,
        ]);
    }

    private function email(): string
    {
        return 'register-'.$this->suffix.'@example.test';
    }
}
