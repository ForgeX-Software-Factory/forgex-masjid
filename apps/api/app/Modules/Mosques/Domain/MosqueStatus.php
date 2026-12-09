<?php

namespace App\Modules\Mosques\Domain;

enum MosqueStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Suspended = 'suspended';
    case Archived = 'archived';

    public function canTransitionTo(self $target): bool
    {
        if ($this === $target) {
            return true;
        }

        return match ($this) {
            self::Pending => in_array($target, [self::Active, self::Archived], true),
            self::Active => in_array($target, [self::Suspended, self::Archived], true),
            self::Suspended => in_array($target, [self::Active, self::Archived], true),
            self::Archived => false,
        };
    }

    /** Mosque staff may edit the profile only while the mosque is pending or active. */
    public function isEditableByStaff(): bool
    {
        return $this === self::Pending || $this === self::Active;
    }

    public function isPubliclyVisible(): bool
    {
        return $this === self::Active;
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }
}
