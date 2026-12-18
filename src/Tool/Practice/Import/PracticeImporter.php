<?php

declare(strict_types=1);

namespace App\Tool\Practice\Import;

use App\Tool\Practice\Entity\EntryKind;
use App\Tool\Practice\Entity\ItemState;
use App\Tool\Practice\Entity\ItemType;
use App\Tool\Practice\Entity\PracticeArea;
use App\Tool\Practice\Entity\PracticeEntry;
use App\Tool\Practice\Entity\PracticeItem;
use App\Tool\Practice\Repository\PracticeAreaRepository;
use App\Tool\Practice\Repository\PracticeItemRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * Gleicht die YAML-Liste (Quelle: inhaber-fragen.yaml, außerhalb dieses Repos) mit der Datenbank ab.
 *
 * Regeln:
 * - Punkte werden über `key` erkannt. Neue Schlüssel werden angelegt.
 * - Inhalt (Bereich, Typ, Titel, Text, Frist, interne Notiz, Reihenfolge) wird übernommen. Stand und Verlauf
 *   (Antworten, Haken) werden nie überschrieben.
 * - Ändern sich Titel oder Text, nachdem schon geantwortet bzw. abgehakt wurde, ist der Punkt wieder offen und
 *   bekommt den Hinweis „bitte prüfen“.
 * - `status: closed` oder ein Punkt, der in der Liste fehlt, wird archiviert (nicht gelöscht). Taucht er wieder
 *   mit `status: open` auf, wird er wiederhergestellt.
 * - Jede Unstimmigkeit in der Liste bricht ab, bevor etwas geändert wird (ImportException).
 */
final readonly class PracticeImporter
{
    public const int MAX_BYTES = 512 * 1024;
    private const string KEY_PATTERN = '/^[a-z0-9][a-z0-9-]{0,63}$/';
    private const array AREA_FIELDS = ['key', 'title'];
    private const array ITEM_FIELDS = ['key', 'area', 'type', 'title', 'text', 'due', 'internal', 'status'];

    public function __construct(
        private EntityManagerInterface $em,
        private PracticeAreaRepository $areas,
        private PracticeItemRepository $items,
        private ClockInterface $clock,
    ) {
    }

    /** @throws ImportException */
    public function run(string $yaml, bool $apply): ImportResult
    {
        [$areaDefs, $itemDefs] = $this->parse($yaml);
        $now = $this->clock->now();
        $result = new ImportResult($apply);

        $areas = $this->areas->findAllByKey();
        foreach ($areaDefs as $position => $def) {
            $area = $areas[$def['key']] ?? null;
            if (null === $area || $area->getTitle() !== $def['title']) {
                $result->areas[] = $def['key'];
            }
            if ($apply) {
                if (null === $area) {
                    $area = new PracticeArea($def['key'], $def['title']);
                    $this->em->persist($area);
                    $areas[$def['key']] = $area;
                }
                $area->setTitle($def['title'])->setPosition($position);
            }
        }

        $existing = $this->items->findAllByKey();
        foreach ($itemDefs as $position => $def) {
            $item = $existing[$def['key']] ?? null;
            unset($existing[$def['key']]);
            $closed = 'closed' === $def['status'];

            if (null === $item) {
                if ($closed) {
                    continue; // nie angelegt und schon erledigt: nichts zu tun
                }
                $result->created[] = $def['key'];
                if ($apply) {
                    $item = new PracticeItem($def['key'], $areas[$def['area']], $def['type'], $def['title'], $now);
                    $this->fill($item, $def, $areas, $position);
                    $this->em->persist($item);
                }
                continue;
            }

            $changed = $this->changedFields($item, $def, $position);
            $textChanged = [] !== array_intersect($changed, ['title', 'text']);
            $reopen = $textChanged && !$item->getState()->isOpen() && !$closed;
            if ([] !== $changed) {
                $result->updated[$def['key']] = $changed;
                if ($reopen) {
                    $result->reopened[] = $def['key'];
                }
            }
            if ($closed && !$item->isArchived()) {
                $result->archived[] = $def['key'];
            } elseif (!$closed && $item->isArchived()) {
                $result->restored[] = $def['key'];
            } elseif ([] === $changed) {
                ++$result->unchanged;
            }

            if (!$apply) {
                continue;
            }
            $this->fill($item, $def, $areas, $position);
            if (!$closed && $item->isArchived()) {
                $item->setArchivedAt(null)->addEntry(new PracticeEntry($item, null, EntryKind::Restored, null, $now));
            }
            // Im Verlauf nur, wenn schon jemand reagiert hat; sonst wäre jede Korrektur vor der ersten Antwort Rauschen.
            if ($textChanged && !$closed && !$item->getEntries()->isEmpty()) {
                $item->addEntry(new PracticeEntry($item, null, EntryKind::Changed, null, $now));
            }
            if ($reopen) {
                $item->setState(ItemState::Open)->setNeedsReview(true);
            }
            if ($closed && !$item->isArchived()) {
                $item->setArchivedAt($now)->addEntry(new PracticeEntry($item, null, EntryKind::Archived, 'In der Liste als geklärt markiert.', $now));
            }
        }

        // In der Liste nicht mehr vorhanden: archivieren, Antworten bleiben.
        foreach ($existing as $key => $item) {
            if ($item->isArchived()) {
                continue;
            }
            $result->archived[] = $key;
            if ($apply) {
                $item->setArchivedAt($now)->addEntry(new PracticeEntry($item, null, EntryKind::Archived, 'Aus der Liste entfernt.', $now));
            }
        }

        if ($apply) {
            $this->em->flush();
        }

        return $result;
    }

    /**
     * @param array{key: string, area: string, type: ItemType, title: string, text: string, due: ?\DateTimeImmutable, internal: ?string, status: string} $def
     * @param array<string, PracticeArea>                                                                                                                    $areas
     */
    private function fill(PracticeItem $item, array $def, array $areas, int $position): void
    {
        $item->setArea($areas[$def['area']])
            ->setType($def['type'])
            ->setTitle($def['title'])
            ->setText($def['text'])
            ->setInternalNote($def['internal'])
            ->setPosition($position);
        // Neues Objekt mit gleichem Datum nicht setzen, sonst schreibt Doctrine bei jedem Import ein UPDATE.
        if ($item->getDueDate()?->format('Y-m-d') !== $def['due']?->format('Y-m-d')) {
            $item->setDueDate($def['due']);
        }
    }

    /**
     * @param array{key: string, area: string, type: ItemType, title: string, text: string, due: ?\DateTimeImmutable, internal: ?string, status: string} $def
     *
     * @return list<string>
     */
    private function changedFields(PracticeItem $item, array $def, int $position): array
    {
        $changed = [];
        if ($item->getArea()->getKey() !== $def['area']) {
            $changed[] = 'area';
        }
        if ($item->getType() !== $def['type']) {
            $changed[] = 'type';
        }
        if ($item->getTitle() !== $def['title']) {
            $changed[] = 'title';
        }
        if ($item->getText() !== $def['text']) {
            $changed[] = 'text';
        }
        if ($item->getDueDate()?->format('Y-m-d') !== $def['due']?->format('Y-m-d')) {
            $changed[] = 'due';
        }
        if ($item->getInternalNote() !== $def['internal']) {
            $changed[] = 'internal';
        }
        if ($item->getPosition() !== $position) {
            $changed[] = 'position';
        }

        return $changed;
    }

    /**
     * @return array{0: list<array{key: string, title: string}>, 1: list<array{key: string, area: string, type: ItemType, title: string, text: string, due: ?\DateTimeImmutable, internal: ?string, status: string}>}
     *
     * @throws ImportException
     */
    private function parse(string $yaml): array
    {
        if (\strlen($yaml) > self::MAX_BYTES) {
            throw new ImportException([\sprintf('Datei zu groß (höchstens %d KB).', self::MAX_BYTES / 1024)]);
        }
        try {
            $data = Yaml::parse($yaml, Yaml::PARSE_DATETIME | Yaml::PARSE_EXCEPTION_ON_INVALID_TYPE);
        } catch (ParseException $e) {
            throw new ImportException(['YAML: '.$e->getMessage()]);
        }
        if (!\is_array($data) || !\is_array($data['areas'] ?? null) || !\is_array($data['items'] ?? null)) {
            throw new ImportException(['Erwartet werden die Listen `areas` und `items`.']);
        }
        $errors = [];
        // Der YAML-Parser macht aus 2026-02-31 stillschweigend den 3. März; deshalb die Schreibweise selbst prüfen.
        preg_match_all('/^\s*due:\s*[\'"]?(\d{4})-(\d{2})-(\d{2})\b/m', $yaml, $dates, \PREG_SET_ORDER);
        foreach ($dates as [, $y, $m, $d]) {
            if (!checkdate((int) $m, (int) $d, (int) $y)) {
                $errors[] = \sprintf('`due: %s-%s-%s` ist kein gültiges Datum.', $y, $m, $d);
            }
        }
        foreach (array_diff(array_keys($data), ['areas', 'items']) as $unknown) {
            $errors[] = \sprintf('Unbekannter Eintrag `%s` auf oberster Ebene.', $unknown);
        }

        $areaDefs = [];
        $areaKeys = [];
        foreach (array_values($data['areas']) as $i => $raw) {
            $where = \sprintf('areas[%d]', $i);
            if (!\is_array($raw)) {
                $errors[] = $where.': kein Eintrag mit key/title.';
                continue;
            }
            foreach (array_diff(array_keys($raw), self::AREA_FIELDS) as $unknown) {
                $errors[] = \sprintf('%s: unbekanntes Feld `%s`.', $where, $unknown);
            }
            $key = $this->string($raw['key'] ?? null);
            $title = $this->string($raw['title'] ?? null);
            if (null === $key || !preg_match(self::KEY_PATTERN, $key)) {
                $errors[] = $where.': `key` fehlt oder enthält mehr als a–z, 0–9, Bindestrich.';
                continue;
            }
            if (isset($areaKeys[$key])) {
                $errors[] = \sprintf('%s: Bereich `%s` doppelt.', $where, $key);
            }
            if (null === $title || mb_strlen($title) > 120) {
                $errors[] = \sprintf('Bereich `%s`: `title` fehlt oder ist länger als 120 Zeichen.', $key);
            }
            $areaKeys[$key] = true;
            $areaDefs[] = ['key' => $key, 'title' => (string) $title];
        }

        $itemDefs = [];
        $itemKeys = [];
        foreach (array_values($data['items']) as $i => $raw) {
            $where = \sprintf('items[%d]', $i);
            if (!\is_array($raw)) {
                $errors[] = $where.': kein Eintrag.';
                continue;
            }
            $key = $this->string($raw['key'] ?? null);
            if (null === $key || !preg_match(self::KEY_PATTERN, $key)) {
                $errors[] = $where.': `key` fehlt oder enthält mehr als a–z, 0–9, Bindestrich.';
                continue;
            }
            $where = \sprintf('Punkt `%s`', $key);
            if (isset($itemKeys[$key])) {
                $errors[] = $where.': Schlüssel doppelt.';
            }
            $itemKeys[$key] = true;
            foreach (array_diff(array_keys($raw), self::ITEM_FIELDS) as $unknown) {
                $errors[] = \sprintf('%s: unbekanntes Feld `%s`.', $where, $unknown);
            }

            $area = $this->string($raw['area'] ?? null);
            if (null === $area || !isset($areaKeys[$area])) {
                $errors[] = \sprintf('%s: Bereich `%s` steht nicht unter `areas`.', $where, $area ?? '');
            }
            $type = ItemType::tryFrom((string) $this->string($raw['type'] ?? null));
            if (null === $type) {
                $errors[] = $where.': `type` muss question, task oder info sein.';
            }
            $title = $this->string($raw['title'] ?? null);
            if (null === $title || mb_strlen($title) > 200) {
                $errors[] = $where.': `title` fehlt oder ist länger als 200 Zeichen.';
            }
            $text = $raw['text'] ?? '';
            if (!\is_string($text)) {
                $errors[] = $where.': `text` muss Text sein.';
                $text = '';
            }
            $internal = $raw['internal'] ?? null;
            if (null !== $internal && !\is_string($internal)) {
                $errors[] = $where.': `internal` muss Text sein.';
                $internal = null;
            }
            $status = $raw['status'] ?? 'open';
            if (!\in_array($status, ['open', 'closed'], true)) {
                $errors[] = $where.': `status` muss open oder closed sein.';
            }
            $due = $this->date($raw['due'] ?? null);
            if (false === $due) {
                $errors[] = $where.': `due` muss ein Datum JJJJ-MM-TT sein.';
                $due = null;
            }

            $itemDefs[] = [
                'key' => $key,
                'area' => (string) $area,
                'type' => $type ?? ItemType::Question,
                'title' => (string) $title,
                'text' => rtrim(str_replace("\r\n", "\n", $text)),
                'due' => $due,
                'internal' => null === $internal || '' === trim($internal) ? null : trim($internal),
                'status' => \is_string($status) ? $status : 'open',
            ];
        }

        if ([] !== $errors) {
            throw new ImportException($errors);
        }

        return [$areaDefs, $itemDefs];
    }

    private function string(mixed $value): ?string
    {
        if (!\is_string($value) && !\is_int($value)) {
            return null;
        }
        $value = trim((string) $value);

        return '' === $value ? null : $value;
    }

    /** @return \DateTimeImmutable|false|null false = ungültig */
    private function date(mixed $value): \DateTimeImmutable|false|null
    {
        if (null === $value) {
            return null;
        }
        if ($value instanceof \DateTimeInterface) {
            $value = $value->format('Y-m-d');
        }
        if (!\is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return false;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return false === $date || $date->format('Y-m-d') !== $value ? false : $date;
    }
}
