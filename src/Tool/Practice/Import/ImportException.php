<?php

declare(strict_types=1);

namespace App\Tool\Practice\Import;

/** Die YAML-Liste ist ungültig; nichts wurde geändert. */
final class ImportException extends \RuntimeException
{
    /** @param list<string> $errors */
    public function __construct(public readonly array $errors)
    {
        parent::__construct("Die Liste ist ungültig:\n- ".implode("\n- ", $errors));
    }
}
