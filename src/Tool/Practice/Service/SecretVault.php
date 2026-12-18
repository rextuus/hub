<?php

declare(strict_types=1);

namespace App\Tool\Practice\Service;

use App\Entity\User;
use App\Tool\Practice\Entity\PracticeSecret;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;

/**
 * Passwörter teilen (PracticeSecretController). Der Server sieht nur Chiffrat und IV; der Schlüssel steht im Link
 * hinter dem # und wird nie übertragen. Abholen ist einmalig und atomar (UPDATE … WHERE noch nicht abgeholt), danach
 * sind Chiffrat und IV weg. Abgelaufenes wird bei jedem Zugriff geleert, Eckdaten nach 30 Tagen gelöscht.
 */
final readonly class SecretVault
{
    /** Ablaufzeiten zur Auswahl: Wert => Bezeichnung */
    public const array LIFETIMES = ['1 hour' => '1 Stunde', '1 day' => '1 Tag', '7 days' => '7 Tage'];
    public const int MAX_CIPHERTEXT = 16384;
    public const int MAX_LABEL = 80;
    private const string B64URL = '/^[A-Za-z0-9_-]+$/';

    public function __construct(
        private EntityManagerInterface $em,
        private ClockInterface $clock,
    ) {
    }

    /** @throws \InvalidArgumentException */
    public function create(User $user, ?string $label, string $ciphertext, string $iv, string $lifetime): PracticeSecret
    {
        if (!\array_key_exists($lifetime, self::LIFETIMES)) {
            throw new \InvalidArgumentException('Unbekannte Ablaufzeit.');
        }
        if ('' === $ciphertext || \strlen($ciphertext) > self::MAX_CIPHERTEXT || !preg_match(self::B64URL, $ciphertext)) {
            throw new \InvalidArgumentException('Ungültiger oder zu langer Inhalt.');
        }
        // AES-GCM: 12 Byte IV = 16 Zeichen base64url
        if (16 !== \strlen($iv) || !preg_match(self::B64URL, $iv)) {
            throw new \InvalidArgumentException('Ungültiger IV.');
        }
        $label = null === $label ? null : trim($label);
        $label = '' === $label ? null : mb_substr($label, 0, self::MAX_LABEL);

        $now = $this->clock->now();
        $secret = new PracticeSecret($user, $label, $ciphertext, $iv, $now, $now->modify('+'.$lifetime));
        $this->em->persist($secret);
        $this->em->flush();

        return $secret;
    }

    /**
     * Einmalig abholen. Gibt Chiffrat und IV zurück und löscht beide im selben Schritt; null, wenn schon abgeholt,
     * zurückgezogen oder abgelaufen (oder es eine andere Anfrage gleichzeitig geschafft hat).
     *
     * @return array{ciphertext: string, iv: string}|null
     */
    public function reveal(PracticeSecret $secret, User $user): ?array
    {
        $now = $this->clock->now();
        $ciphertext = $secret->getCiphertext();
        $iv = $secret->getIv();
        if (null === $ciphertext || null === $iv || 'waiting' !== $secret->status($now)) {
            return null;
        }
        $claimed = $this->em->getConnection()->executeStatement(
            'UPDATE practice_secret SET ciphertext = NULL, iv = NULL, viewed_at = ?, viewed_by_name = ? WHERE id = ? AND viewed_at IS NULL AND withdrawn_at IS NULL AND ciphertext IS NOT NULL AND expires_at > ?',
            [$now->format('Y-m-d H:i:s'), mb_substr($user->getPublicName(), 0, 80), $secret->getId(), $now->format('Y-m-d H:i:s')],
        );
        $this->em->refresh($secret);

        return 1 === $claimed ? ['ciphertext' => $ciphertext, 'iv' => $iv] : null;
    }

    public function withdraw(PracticeSecret $secret): void
    {
        $secret->withdraw($this->clock->now());
        $this->em->flush();
    }

    /** Abgelaufene Inhalte leeren, alte Eckdaten löschen. */
    public function purge(): void
    {
        $now = $this->clock->now();
        $connection = $this->em->getConnection();
        $connection->executeStatement('UPDATE practice_secret SET ciphertext = NULL, iv = NULL WHERE ciphertext IS NOT NULL AND expires_at <= ?', [$now->format('Y-m-d H:i:s')]);
        $connection->executeStatement('DELETE FROM practice_secret WHERE created_at < ?', [$now->modify('-30 days')->format('Y-m-d H:i:s')]);
    }
}
