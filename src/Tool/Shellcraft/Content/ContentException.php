<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Content;

/** Eine Inhaltsdatei ist kaputt (Schema, fehlende Felder, doppelte IDs …). Die Meldung nennt Datei und Stelle. */
final class ContentException extends \RuntimeException
{
}
