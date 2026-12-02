<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** Benutzer in EasyAdmin: Passwort wird gehasht, leeres Feld beim Bearbeiten lässt es unverändert. */
final class UserAdminTest extends WebTestCase
{
    public function testPasswordIsHashedAndKeptWhenLeftEmpty(): void
    {
        $client = self::createClient();
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $hasher = self::getContainer()->get(UserPasswordHasherInterface::class);

        $admin = (new User())->setEmail('admin-'.bin2hex(random_bytes(4)).'@example.test')->setRoles(['ROLE_ADMIN'])->setPassword('x');
        $user = (new User())->setEmail('user-'.bin2hex(random_bytes(4)).'@example.test');
        $user->setPassword($hasher->hashPassword($user, 'altes-passwort'));
        $em->persist($admin);
        $em->persist($user);
        $em->flush();
        $client->loginUser($admin);

        try {
            // Nur den Anzeigenamen ändern, Passwort leer lassen
            $client->request('GET', '/admin/user/'.$user->getId().'/edit');
            self::assertResponseIsSuccessful();
            $client->submitForm('Save changes', ['User[displayName]' => 'Neu '.$user->getId()]);
            self::assertResponseRedirects();

            $em->clear();
            $reloaded = $em->find(User::class, $user->getId());
            self::assertSame('Neu '.$user->getId(), $reloaded->getDisplayName());
            self::assertTrue($hasher->isPasswordValid($reloaded, 'altes-passwort'));

            // Neues Passwort setzen: landet gehasht in der DB
            $client->request('GET', '/admin/user/'.$user->getId().'/edit');
            $client->submitForm('Save changes', ['User[plainPassword]' => 'neues-passwort']);
            self::assertResponseRedirects();

            $em->clear();
            $reloaded = $em->find(User::class, $user->getId());
            self::assertNotSame('neues-passwort', $reloaded->getPassword());
            self::assertTrue($hasher->isPasswordValid($reloaded, 'neues-passwort'));
        } finally {
            $em->clear();
            foreach ([$admin->getId(), $user->getId()] as $id) {
                $em->remove($em->find(User::class, $id));
            }
            $em->flush();
        }
    }
}
