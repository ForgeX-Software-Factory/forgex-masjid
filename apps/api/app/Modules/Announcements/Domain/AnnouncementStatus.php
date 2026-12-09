<?php

namespace App\Modules\Announcements\Domain;

use DateTimeInterface;

/**
 * Announcement lifecycle. Admins store draft, published and archived.
 * "scheduled" (published, publish time still ahead) and "expired" (published,
 * expiry passed) are derived from server time and never stored, so the
 * publication window is the single source of truth and no job flips states.
 */
enum AnnouncementStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Published = 'published';
    case Expired = 'expired';
    case Archived = 'archived';

    /** The status at [$now], derived from the stored status and the publication window. */
    public static function effective(
        self $stored,
        ?DateTimeInterface $publishAt,
        ?DateTimeInterface $expiresAt,
        DateTimeInterface $now,
    ): self {
        if ($stored !== self::Published) {
            return $stored;
        }

        if ($publishAt !== null && $now < $publishAt) {
            return self::Scheduled;
        }

        return $expiresAt !== null && $now >= $expiresAt ? self::Expired : self::Published;
    }

    /**
     * Values that may be stored.
     *
     * @return list<string>
     */
    public static function storedValues(): array
    {
        return [self::Draft->value, self::Published->value, self::Archived->value];
    }
}
