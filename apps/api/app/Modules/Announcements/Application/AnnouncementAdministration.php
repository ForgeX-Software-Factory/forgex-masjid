<?php

namespace App\Modules\Announcements\Application;

use App\Models\Announcement;
use App\Models\Mosque;
use App\Models\UserProfile;
use App\Modules\Announcements\Domain\AnnouncementStatus;
use App\Modules\Audit\Application\AuditLogger;
use App\Modules\SharedKernel\Domain\DomainRuleViolation;
use Illuminate\Support\Facades\DB;

/**
 * Create and edit announcements. Text and expiry stay editable until the
 * announcement is archived; the publish time and the follower notification
 * are fixed once the announcement has become visible.
 */
class AnnouncementAdministration
{
    /** Fields that may change after the announcement has become visible. */
    public const ALWAYS_EDITABLE = ['title', 'body', 'expires_at'];

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $attributes  Validated attributes.
     */
    public function create(UserProfile $actor, Mosque $mosque, array $attributes): Announcement
    {
        return DB::transaction(function () use ($actor, $mosque, $attributes): Announcement {
            $announcement = new Announcement($attributes);
            $announcement->mosque_id = $mosque->getKey();
            $announcement->status = AnnouncementStatus::Draft->value;
            $announcement->created_by = $actor->getKey();
            $announcement->save();

            $this->audit->record($actor, 'announcement.created', 'announcement', $announcement->getKey(), $mosque->getKey(), [
                'title' => $announcement->title,
            ]);

            return $announcement->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $changes  Validated attributes.
     */
    public function update(UserProfile $actor, Announcement $announcement, array $changes): Announcement
    {
        return DB::transaction(function () use ($actor, $announcement, $changes): Announcement {
            $announcement = Announcement::query()->lockForUpdate()->findOrFail($announcement->getKey());
            AnnouncementGuards::assertNotArchived($announcement);

            $locked = array_diff(array_keys($changes), self::ALWAYS_EDITABLE);
            if ($locked !== [] && ! AnnouncementGuards::notYetVisible($announcement)) {
                throw new DomainRuleViolation(
                    'ANNOUNCEMENT_LOCKED',
                    'The publish time and follower notification cannot change after the announcement is visible.',
                );
            }

            $announcement->fill($changes)->save();

            $this->audit->record($actor, 'announcement.updated', 'announcement', $announcement->getKey(), $announcement->mosque_id, [
                'fields' => array_keys($changes),
            ]);

            return $announcement->refresh();
        });
    }
}
