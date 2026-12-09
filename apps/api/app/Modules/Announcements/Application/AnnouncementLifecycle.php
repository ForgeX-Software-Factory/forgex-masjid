<?php

namespace App\Modules\Announcements\Application;

use App\Models\Announcement;
use App\Models\UserProfile;
use App\Modules\Announcements\Domain\AnnouncementStatus;
use App\Modules\Audit\Application\AuditLogger;
use App\Modules\Notifications\Application\AnnouncementCampaigns;
use App\Modules\SharedKernel\Domain\DomainRuleViolation;
use Closure;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Admin lifecycle transitions. Each runs under a row lock and is idempotent
 * when the announcement is already in the target state.
 *
 *   draft --publish--> published (scheduled until publish_at, expired after expires_at)
 *   published, before publish_at --unpublish--> draft
 *   draft | published --archive--> archived
 *
 * Follower notifications are queued after the publication commits. A failure
 * to queue them never rolls back the publication: the scheduler retries.
 */
class AnnouncementLifecycle
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly AnnouncementCampaigns $campaigns,
    ) {}

    public function publish(UserProfile $actor, Announcement $announcement): Announcement
    {
        $announcement = $this->transition($actor, $announcement, 'published', function (Announcement $announcement): bool {
            if ($announcement->storedStatus() === AnnouncementStatus::Published) {
                return false;
            }
            AnnouncementGuards::assertNotArchived($announcement);

            $announcement->publish_at ??= now()->startOfSecond();
            if ($announcement->expires_at !== null && $announcement->expires_at <= now()) {
                throw new DomainRuleViolation('ANNOUNCEMENT_EXPIRED', 'The expiry time has already passed.');
            }

            $announcement->status = AnnouncementStatus::Published->value;

            return true;
        });

        try {
            $this->campaigns->dispatchIfDue($announcement);
        } catch (Throwable $exception) {
            report($exception);
        }

        return $announcement;
    }

    public function unpublish(UserProfile $actor, Announcement $announcement): Announcement
    {
        return $this->transition($actor, $announcement, 'unpublished', function (Announcement $announcement): bool {
            if ($announcement->storedStatus() === AnnouncementStatus::Draft) {
                return false;
            }
            AnnouncementGuards::assertNotArchived($announcement);

            if ($announcement->effectiveStatus() !== AnnouncementStatus::Scheduled) {
                throw new DomainRuleViolation(
                    'ANNOUNCEMENT_ALREADY_VISIBLE',
                    'A visible announcement cannot return to draft. Archive it instead.',
                );
            }

            $announcement->status = AnnouncementStatus::Draft->value;

            return true;
        });
    }

    public function archive(UserProfile $actor, Announcement $announcement): Announcement
    {
        return $this->transition($actor, $announcement, 'archived', function (Announcement $announcement): bool {
            if ($announcement->storedStatus() === AnnouncementStatus::Archived) {
                return false;
            }

            $announcement->status = AnnouncementStatus::Archived->value;

            return true;
        });
    }

    /**
     * @param  Closure(Announcement): bool  $apply  Mutates the locked announcement; returns false when nothing changed.
     */
    private function transition(UserProfile $actor, Announcement $announcement, string $event, Closure $apply): Announcement
    {
        return DB::transaction(function () use ($actor, $announcement, $event, $apply): Announcement {
            $announcement = Announcement::query()->lockForUpdate()->findOrFail($announcement->getKey());

            if ($apply($announcement)) {
                $announcement->save();
                $this->audit->record($actor, "announcement.{$event}", 'announcement', $announcement->getKey(), $announcement->mosque_id);
            }

            return $announcement;
        });
    }
}
