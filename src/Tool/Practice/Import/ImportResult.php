<?php

declare(strict_types=1);

namespace App\Tool\Practice\Import;

/** Ergebnis bzw. Vorschau eines Imports (PracticeImporter::run). */
final class ImportResult
{
    /** @var list<string> */
    public array $created = [];

    /** @var array<string, list<string>> Schlüssel => geänderte Felder */
    public array $updated = [];

    /** @var list<string> Text geändert, nachdem schon geantwortet bzw. abgehakt wurde → wieder offen */
    public array $reopened = [];

    /** @var list<string> */
    public array $archived = [];

    /** @var list<string> */
    public array $restored = [];

    /** @var list<string> Bereiche neu oder umbenannt */
    public array $areas = [];

    public int $unchanged = 0;

    public function __construct(public readonly bool $applied)
    {
    }

    public function hasChanges(): bool
    {
        return [] !== $this->created || [] !== $this->updated || [] !== $this->archived || [] !== $this->restored || [] !== $this->areas;
    }

    /** @return list<string> Zeilen für Menschen (Skript, Konsole). */
    public function summary(): array
    {
        $lines = [($this->applied ? 'Übernommen' : 'Vorschau, nichts geändert').': '.($this->hasChanges() ? \sprintf(
            '%d neu · %d geändert (davon %d wieder offen) · %d archiviert · %d wiederhergestellt · %d unverändert',
            \count($this->created), \count($this->updated), \count($this->reopened), \count($this->archived), \count($this->restored), $this->unchanged,
        ) : 'keine Änderungen')];
        foreach ($this->areas as $key) {
            $lines[] = '  Bereich  '.$key;
        }
        foreach ($this->created as $key) {
            $lines[] = '  neu      '.$key;
        }
        foreach ($this->updated as $key => $fields) {
            $lines[] = \sprintf('  %s %s (%s)', \in_array($key, $this->reopened, true) ? 'offen   ' : 'geändert', $key, implode(', ', $fields));
        }
        foreach ($this->archived as $key) {
            $lines[] = '  archiv   '.$key;
        }
        foreach ($this->restored as $key) {
            $lines[] = '  zurück   '.$key;
        }

        return $lines;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'applied' => $this->applied,
            'changes' => $this->hasChanges(),
            'areas' => $this->areas,
            'created' => $this->created,
            'updated' => $this->updated,
            'reopened' => $this->reopened,
            'archived' => $this->archived,
            'restored' => $this->restored,
            'unchanged' => $this->unchanged,
            'summary' => $this->summary(),
        ];
    }
}
