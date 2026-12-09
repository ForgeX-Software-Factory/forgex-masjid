<?php

namespace App\Modules\Competitions\Domain;

use DateTimeInterface;

/**
 * Competition lifecycle. Admins store draft, scheduled, closed,
 * results_published and archived. "open" is never stored: a scheduled
 * competition is open while server time is inside its window, so the window
 * is the single source of truth and no scheduler is needed.
 */
enum CompetitionStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Open = 'open';
    case Closed = 'closed';
    case ResultsPublished = 'results_published';
    case Archived = 'archived';

    /** The status participants see at [$now], derived from the stored status and the window. */
    public static function effective(self $stored, DateTimeInterface $startsAt, DateTimeInterface $endsAt, DateTimeInterface $now): self
    {
        if ($stored !== self::Scheduled) {
            return $stored;
        }

        if ($now < $startsAt) {
            return self::Scheduled;
        }

        return $now < $endsAt ? self::Open : self::Closed;
    }

    /** Statuses visible to the public (draft and archived are not). */
    public function isPublic(): bool
    {
        return ! in_array($this, [self::Draft, self::Archived], true);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }
}
