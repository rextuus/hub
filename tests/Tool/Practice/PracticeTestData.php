<?php

declare(strict_types=1);

namespace App\Tests\Tool\Practice;

use Doctrine\ORM\EntityManagerInterface;

/** Erfundene Liste für die Tests. Niemals echte Praxisinhalte ins Repo (öffentlich). */
final class PracticeTestData
{
    /** Testkonten werden über dieses Präfix wieder entfernt (reset). */
    public const string EMAIL_PREFIX = 'practice-test-';

    public const string YAML = <<<'YAML'
        areas:
          - key: general
            title: Allgemein
          - key: devices
            title: Geräte
        items:
          - key: coffee-machine
            area: general
            type: question
            title: Welche Kaffeemaschine steht in der Küche?
            text: |
              Marke und Modell reichen.
            due: 2030-01-31
            internal: T-01 nur intern
          - key: water-plants
            area: general
            type: task
            title: Pflanzen gießen
            text: Bitte einmal pro Woche.
          - key: printer-notice
            area: devices
            type: info
            title: Drucker wird getauscht
        YAML;

    /** Leert die Praxis-Tabellen und Testkonten der Testdatenbank (der Import archiviert alles, was nicht in der Liste steht). */
    public static function reset(EntityManagerInterface $em): void
    {
        $connection = $em->getConnection();
        foreach (['practice_entry', 'practice_item', 'practice_area', 'practice_api_token', 'practice_backup_data', 'practice_backup', 'practice_secret'] as $table) {
            $connection->executeStatement('DELETE FROM '.$table);
        }
        $connection->executeStatement('DELETE FROM `user` WHERE email LIKE ?', [self::EMAIL_PREFIX.'%']);
        $em->clear();
    }
}
