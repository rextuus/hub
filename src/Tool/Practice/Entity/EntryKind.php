<?php

declare(strict_types=1);

namespace App\Tool\Practice\Entity;

/** Art eines Eintrags im Verlauf eines Punkts. */
enum EntryKind: string
{
    case Answer = 'answer';
    case Comment = 'comment';
    case Done = 'done';
    case NotApplicable = 'not_applicable';
    case Reopened = 'reopened';
    /** Rückfrage eines Admins, öffnet den Punkt wieder. */
    case FollowUp = 'follow_up';
    /** Frage oder Text wurde per Import geändert. */
    case Changed = 'changed';
    case Archived = 'archived';
    case Restored = 'restored';

    public function label(): string
    {
        return match ($this) {
            self::Answer => 'Antwort',
            self::Comment => 'Anmerkung',
            self::Done => 'erledigt',
            self::NotApplicable => 'betrifft uns nicht',
            self::Reopened => 'wieder geöffnet',
            self::FollowUp => 'Rückfrage',
            self::Changed => 'Frage ergänzt',
            self::Archived => 'archiviert',
            self::Restored => 'wiederhergestellt',
        };
    }
}
