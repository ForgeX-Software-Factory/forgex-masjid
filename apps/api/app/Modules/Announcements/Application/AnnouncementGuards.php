<?php

namespace App\Modules\Announcements\Application;

use App\Models\Announcement;
use App\Modules\Announcements\Domain\AnnouncementStatus;
use App\Modules\SharedKernel\Domain\DomainRuleViolation;

final class AnnouncementGuards
{
    public static function assertNotArchived(Announcement $announcement): void
    {
        if ($announcement->storedStatus() === AnnouncementStatus::Archived) {
            throw new DomainRuleViolation('ANNOUNCEMENT_ARCHIVED', 'Archived announcements are read-only.');
        }
    }

    /** A draft, or published with its publish time still ahead. */
    public static function notYetVisible(Announcement $announcement): bool
    {
        return in_array($announcement->effectiveStatus(), [AnnouncementStatus::Draft, AnnouncementStatus::Scheduled], true);
    }
}
