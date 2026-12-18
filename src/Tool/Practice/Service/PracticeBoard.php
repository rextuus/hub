<?php

declare(strict_types=1);

namespace App\Tool\Practice\Service;

use App\Entity\User;
use App\Tool\Practice\Entity\EntryKind;
use App\Tool\Practice\Entity\ItemState;
use App\Tool\Practice\Entity\ItemType;
use App\Tool\Practice\Entity\PracticeEntry;
use App\Tool\Practice\Entity\PracticeItem;
use Symfony\Component\Clock\ClockInterface;

/**
 * Was Inhaber und Admins mit einem Punkt tun können. Jede Aktion schreibt einen Eintrag in den Verlauf; der
 * Aufrufer speichert (flush).
 */
final readonly class PracticeBoard
{
    public const int MAX_BODY_LENGTH = 5000;

    public const string ANSWER = 'answer';
    public const string COMMENT = 'comment';
    public const string DONE = 'done';
    public const string NOT_APPLICABLE = 'not_applicable';
    public const string REOPEN = 'reopen';
    public const string FOLLOW_UP = 'follow_up';
    public const string ARCHIVE = 'archive';
    public const string RESTORE = 'restore';

    private const array ADMIN_ONLY = [self::FOLLOW_UP, self::ARCHIVE, self::RESTORE];

    public function __construct(private ClockInterface $clock)
    {
    }

    /**
     * Aktionen, die für diesen Punkt gerade angeboten werden (Reihenfolge = Reihenfolge der Knöpfe).
     *
     * @return list<string>
     */
    public function actionsFor(PracticeItem $item, bool $admin): array
    {
        if ($item->isArchived()) {
            return $admin ? [self::RESTORE] : [];
        }
        $actions = match (true) {
            !$item->getState()->isOpen() => [self::COMMENT, self::REOPEN],
            ItemType::Question === $item->getType() => [self::ANSWER, self::NOT_APPLICABLE],
            default => [self::DONE, self::COMMENT, self::NOT_APPLICABLE],
        };
        if ($admin) {
            array_push($actions, self::FOLLOW_UP, self::ARCHIVE);
        }

        return $actions;
    }

    /**
     * @throws \InvalidArgumentException mit einer Meldung für die Oberfläche
     */
    public function apply(PracticeItem $item, User $user, string $action, ?string $body, bool $admin): PracticeEntry
    {
        if (!\in_array($action, $this->actionsFor($item, $admin), true)) {
            throw new \InvalidArgumentException(\in_array($action, self::ADMIN_ONLY, true) && !$admin ? 'Diese Aktion ist nur für Admins.' : 'Diese Aktion passt gerade nicht zu diesem Punkt.');
        }
        $body = null === $body ? null : trim(str_replace("\r\n", "\n", $body));
        $body = '' === $body ? null : $body;
        if (null !== $body && mb_strlen($body) > self::MAX_BODY_LENGTH) {
            throw new \InvalidArgumentException(\sprintf('Der Text ist zu lang (höchstens %d Zeichen).', self::MAX_BODY_LENGTH));
        }
        if (null === $body && \in_array($action, [self::ANSWER, self::COMMENT, self::FOLLOW_UP], true)) {
            throw new \InvalidArgumentException('Bitte erst etwas in das Textfeld schreiben.');
        }

        $now = $this->clock->now();
        $kind = match ($action) {
            self::ANSWER => EntryKind::Answer,
            self::COMMENT => EntryKind::Comment,
            self::DONE => EntryKind::Done,
            self::NOT_APPLICABLE => EntryKind::NotApplicable,
            self::REOPEN => EntryKind::Reopened,
            self::FOLLOW_UP => EntryKind::FollowUp,
            self::ARCHIVE => EntryKind::Archived,
            self::RESTORE => EntryKind::Restored,
        };
        match ($action) {
            self::ANSWER => $item->setState(ItemState::Answered),
            self::DONE => $item->setState(ItemState::Done),
            self::NOT_APPLICABLE => $item->setState(ItemState::NotApplicable),
            self::REOPEN, self::FOLLOW_UP => $item->setState(ItemState::Open),
            self::ARCHIVE => $item->setArchivedAt($now),
            self::RESTORE => $item->setArchivedAt(null),
            default => null,
        };
        // Eine Rückfrage will gesehen werden; jede Reaktion der Inhaber erledigt den Hinweis.
        if (self::FOLLOW_UP === $action) {
            $item->setNeedsReview(true);
        } elseif (!$admin) {
            $item->setNeedsReview(false);
        }

        $entry = new PracticeEntry($item, $user, $kind, $body, $now);
        $item->addEntry($entry);

        return $entry;
    }

    /**
     * Aufteilung für die Oberfläche: ein Senden-Knopf am Textfeld (Antwort bzw. Nachricht), daneben kleine Knöpfe für
     * Haken & Co., Admin-Aktionen getrennt.
     *
     * @return array{send: ?array{action: string, label: string}, chips: list<array{action: string, label: string}>, admin: list<array{action: string, label: string}>}
     */
    public function layoutFor(PracticeItem $item, bool $admin): array
    {
        $actions = $this->actionsFor($item, $admin);
        $send = \in_array(self::ANSWER, $actions, true) ? self::ANSWER : (\in_array(self::COMMENT, $actions, true) ? self::COMMENT : null);
        $describe = static fn (string $a): array => ['action' => $a, 'label' => self::actionLabel($a, $item)];
        $rest = array_values(array_diff($actions, [self::ANSWER, self::COMMENT]));

        return [
            'send' => null === $send ? null : $describe($send),
            'chips' => array_map($describe, array_values(array_diff($rest, self::ADMIN_ONLY))),
            'admin' => array_map($describe, array_values(array_intersect($rest, self::ADMIN_ONLY))),
        ];
    }

    public static function actionLabel(string $action, PracticeItem $item): string
    {
        return match ($action) {
            self::ANSWER, self::COMMENT => 'Senden',
            self::DONE => ItemType::Info === $item->getType() ? '👍 Gelesen' : '✓ Erledigt',
            self::NOT_APPLICABLE => 'Betrifft uns nicht',
            self::REOPEN => '↺ Wieder öffnen',
            self::FOLLOW_UP => 'Als Rückfrage senden',
            self::ARCHIVE => 'Archivieren',
            self::RESTORE => 'Wiederherstellen',
            default => $action,
        };
    }
}
