<?php

declare(strict_types=1);

namespace App\Tool\Practice\Export;

use App\Tool\Practice\Entity\ItemState;
use App\Tool\Practice\Entity\PracticeEntry;
use App\Tool\Practice\Entity\PracticeItem;
use App\Tool\Practice\Repository\PracticeItemRepository;
use Symfony\Component\Clock\ClockInterface;

/**
 * Stand und Verlauf aller Punkte für den Weg zurück in die Doku (Sync-Skript `pull`, app:practice:export).
 * Enthält auch die internen Notizen: nur über Admin-Wege erreichbar (API-Token, Konsole).
 */
final readonly class PracticeExporter
{
    public function __construct(
        private PracticeItemRepository $items,
        private ClockInterface $clock,
    ) {
    }

    public function markdown(): string
    {
        $active = $this->items->findForBoard(false);
        $archived = array_values(array_filter($this->items->findForBoard(true), static fn (PracticeItem $i): bool => !$i->getEntries()->isEmpty()));

        $counts = array_fill_keys(array_map(static fn (ItemState $s): string => $s->value, ItemState::cases()), 0);
        foreach ($active as $item) {
            ++$counts[$item->getState()->value];
        }
        $lines = [
            '# Antworten der Praxisinhaber',
            '',
            \sprintf('Stand: %s · Export aus dem Hub (`/practice`). Nicht von Hand bearbeiten, wird beim nächsten `pull` überschrieben.', $this->clock->now()->format('d.m.Y H:i')),
            '',
            implode(' · ', array_map(static fn (ItemState $s): string => \sprintf('%s %d', $s->label(), $counts[$s->value]), ItemState::cases())).\sprintf(' · archiviert (mit Verlauf) %d', \count($archived)),
        ];

        $area = null;
        foreach ($active as $item) {
            if ($item->getArea() !== $area) {
                $area = $item->getArea();
                array_push($lines, '', '## '.$area->getTitle());
            }
            array_push($lines, '', ...$this->itemLines($item));
        }
        if ([] !== $archived) {
            array_push($lines, '', '## Archiviert');
            foreach ($archived as $item) {
                array_push($lines, '', ...$this->itemLines($item));
            }
        }

        return implode("\n", $lines)."\n";
    }

    /** @return array<string, mixed> */
    public function data(): array
    {
        $items = [];
        foreach ([...$this->items->findForBoard(false), ...$this->items->findForBoard(true)] as $item) {
            $items[] = [
                'key' => $item->getKey(),
                'area' => $item->getArea()->getKey(),
                'type' => $item->getType()->value,
                'title' => $item->getTitle(),
                'state' => $item->getState()->value,
                'needs_review' => $item->isNeedsReview(),
                'archived' => $item->isArchived(),
                'due' => $item->getDueDate()?->format('Y-m-d'),
                'last_activity' => $item->getLastActivityAt()->format(\DATE_ATOM),
                'entries' => array_map(static fn (PracticeEntry $e): array => [
                    'at' => $e->getCreatedAt()->format(\DATE_ATOM),
                    'author' => $e->getAuthorName(),
                    'kind' => $e->getKind()->value,
                    'body' => $e->getBody(),
                ], $item->getEntries()->getValues()),
            ];
        }

        return ['exported_at' => $this->clock->now()->format(\DATE_ATOM), 'items' => $items];
    }

    /** @return list<string> */
    private function itemLines(PracticeItem $item): array
    {
        $meta = [$item->getType()->label(), '**'.$item->getState()->label().'**'];
        if (null !== $item->getDueDate()) {
            $meta[] = 'Frist '.$item->getDueDate()->format('d.m.Y');
        }
        if ($item->isNeedsReview()) {
            $meta[] = 'bitte prüfen';
        }
        if (null !== $item->getInternalNote()) {
            $meta[] = 'intern: '.$item->getInternalNote();
        }
        $lines = [\sprintf('### %s · %s', $item->getKey(), $item->getTitle()), '', implode(' · ', $meta)];

        $entries = $item->getEntries()->getValues();
        if ([] === $entries) {
            return [...$lines, '', '- noch keine Reaktion'];
        }
        $lines[] = '';
        foreach ($entries as $entry) {
            $head = \sprintf('- %s · %s · %s', $entry->getCreatedAt()->format('d.m.Y H:i'), $entry->getAuthorName(), $entry->getKind()->label());
            $body = $entry->getBody();
            if (null === $body) {
                $lines[] = $head;
                continue;
            }
            $bodyLines = explode("\n", $body);
            $lines[] = $head.': '.array_shift($bodyLines);
            foreach ($bodyLines as $line) {
                $lines[] = rtrim('  '.$line);
            }
        }

        return $lines;
    }
}
