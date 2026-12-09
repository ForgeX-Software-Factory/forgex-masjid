<?php

namespace App\Modules\Ramadan\Domain;

enum SeasonStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';

    /**
     * Seasons move forward only. Archived seasons are historical and never
     * overwritten (ADR-010); reopening one needs a separate platform decision.
     */
    public function canTransitionTo(self $target): bool
    {
        return $this === $target || match ($this) {
            self::Draft => $target === self::Published,
            self::Published => $target === self::Archived,
            self::Archived => false,
        };
    }

    /** Published and archived seasons are public; archived ones as read-only history. */
    public function isPublic(): bool
    {
        return $this !== self::Draft;
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }
}
