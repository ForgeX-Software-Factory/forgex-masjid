<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\Role;
use App\Modules\Notifications\Application\Jobs\SendAnnouncementCampaign;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\InteractsWithAnnouncements;
use Tests\Concerns\InteractsWithMosques;
use Tests\TestCase;

class AnnouncementAdminTest extends TestCase
{
    use InteractsWithAnnouncements;
    use InteractsWithMosques;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->fakeSupabaseVerifier();
        Queue::fake();
    }

    public function test_manager_creates_edits_and_publishes_an_announcement(): void
    {
        $this->freezeSecond();
        $manager = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($manager, $mosque, 'content_manager');

        $id = $this->actingAsProfile($manager)->postJson("/api/v1/admin/mosques/{$mosque->id}/announcements", [
            'title' => 'صلاة التراويح',
            'body' => 'تبدأ صلاة التراويح الساعة التاسعة.',
            'expires_at' => now()->addWeek()->setTimezone('Asia/Riyadh')->toIso8601String(),
            'notify_followers' => true,
        ])->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.effective_status', 'draft')
            ->assertJsonPath('data.notify_followers', true)
            ->assertJsonPath('data.publish_at', null)
            ->assertJsonPath('data.expires_at', now()->addWeek()->utc()->toIso8601String())
            ->assertJsonPath('data.notifications', ['queued' => 0, 'sent' => 0, 'failed' => 0])
            ->json('data.id');

        $this->actingAsProfile($manager)->patchJson("/api/v1/admin/announcements/{$id}", ['title' => 'صلاة التراويح والقيام'])
            ->assertOk()->assertJsonPath('data.title', 'صلاة التراويح والقيام');

        $this->actingAsProfile($manager)->postJson("/api/v1/admin/announcements/{$id}/publish")
            ->assertOk()
            ->assertJsonPath('data.status', 'published')
            ->assertJsonPath('data.effective_status', 'published')
            ->assertJsonPath('data.publish_at', now()->toIso8601String());

        // Idempotent.
        $this->actingAsProfile($manager)->postJson("/api/v1/admin/announcements/{$id}/publish")->assertOk();

        $this->assertSame(
            ['announcement.created', 'announcement.updated', 'announcement.published'],
            AuditLog::query()->where('subject_id', $id)->orderBy('created_at')->orderBy('id')->pluck('action')->all(),
        );
        Queue::assertPushed(SendAnnouncementCampaign::class, 1);

        $this->actingAsProfile($manager)->getJson("/api/v1/admin/mosques/{$mosque->id}/announcements")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $id);
    }

    public function test_scheduled_announcement_can_return_to_draft_until_it_is_visible(): void
    {
        $manager = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($manager, $mosque, 'mosque_admin');
        $scheduled = $this->announcement($mosque, 'published', ['publish_at' => now()->addDay()]);
        $visible = $this->announcement($mosque);

        $this->actingAsProfile($manager)->getJson("/api/v1/admin/announcements/{$scheduled->id}")
            ->assertJsonPath('data.effective_status', 'scheduled');

        $this->actingAsProfile($manager)->patchJson("/api/v1/admin/announcements/{$scheduled->id}", [
            'publish_at' => now()->addDays(2)->toIso8601String(),
            'notify_followers' => true,
        ])->assertOk()->assertJsonPath('data.notify_followers', true);

        $this->actingAsProfile($manager)->postJson("/api/v1/admin/announcements/{$scheduled->id}/unpublish")
            ->assertOk()->assertJsonPath('data.status', 'draft');

        $this->actingAsProfile($manager)->postJson("/api/v1/admin/announcements/{$visible->id}/unpublish")
            ->assertStatus(409)->assertJsonPath('error.code', 'ANNOUNCEMENT_ALREADY_VISIBLE');
    }

    public function test_publish_time_and_notification_are_locked_once_visible(): void
    {
        $manager = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($manager, $mosque, 'content_manager');
        $visible = $this->announcement($mosque);

        $this->actingAsProfile($manager)->patchJson("/api/v1/admin/announcements/{$visible->id}", ['notify_followers' => true])
            ->assertStatus(409)->assertJsonPath('error.code', 'ANNOUNCEMENT_LOCKED');
        $this->actingAsProfile($manager)->patchJson("/api/v1/admin/announcements/{$visible->id}", [
            'publish_at' => now()->addDay()->toIso8601String(),
        ])->assertStatus(409)->assertJsonPath('error.code', 'ANNOUNCEMENT_LOCKED');

        // Text and expiry stay editable.
        $this->actingAsProfile($manager)->patchJson("/api/v1/admin/announcements/{$visible->id}", [
            'body' => 'نص معدل',
            'expires_at' => now()->addDays(3)->toIso8601String(),
        ])->assertOk()->assertJsonPath('data.body', 'نص معدل');
    }

    public function test_archived_announcements_are_read_only(): void
    {
        $manager = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($manager, $mosque, 'content_manager');
        $announcement = $this->announcement($mosque);

        $this->actingAsProfile($manager)->postJson("/api/v1/admin/announcements/{$announcement->id}/archive")
            ->assertOk()->assertJsonPath('data.status', 'archived');
        $this->actingAsProfile($manager)->postJson("/api/v1/admin/announcements/{$announcement->id}/archive")->assertOk();

        $this->actingAsProfile($manager)->patchJson("/api/v1/admin/announcements/{$announcement->id}", ['title' => 'x'])
            ->assertStatus(409)->assertJsonPath('error.code', 'ANNOUNCEMENT_ARCHIVED');
        $this->actingAsProfile($manager)->postJson("/api/v1/admin/announcements/{$announcement->id}/publish")
            ->assertStatus(409)->assertJsonPath('error.code', 'ANNOUNCEMENT_ARCHIVED');
    }

    public function test_publishing_an_expired_announcement_is_refused(): void
    {
        $manager = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($manager, $mosque, 'content_manager');
        $draft = $this->announcement($mosque, 'draft', ['publish_at' => now()->subDays(3), 'expires_at' => now()->subDay()]);

        $this->actingAsProfile($manager)->postJson("/api/v1/admin/announcements/{$draft->id}/publish")
            ->assertStatus(409)->assertJsonPath('error.code', 'ANNOUNCEMENT_EXPIRED');
        $this->assertSame('draft', $draft->fresh()->status);
    }

    public function test_validation(): void
    {
        $manager = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($manager, $mosque, 'content_manager');
        $url = "/api/v1/admin/mosques/{$mosque->id}/announcements";

        $this->actingAsProfile($manager)->postJson($url, [])
            ->assertStatus(422)->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonValidationErrors(['title', 'body'], 'error.details');

        $this->actingAsProfile($manager)->postJson($url, [
            'title' => str_repeat('ا', 201),
            'body' => str_repeat('ب', 5001),
        ])->assertStatus(422)->assertJsonValidationErrors(['title', 'body'], 'error.details');

        $this->actingAsProfile($manager)->postJson($url, [
            'title' => 'عنوان',
            'body' => 'نص',
            'publish_at' => now()->addDays(2)->toIso8601String(),
            'expires_at' => now()->addDay()->toIso8601String(),
        ])->assertStatus(422)->assertJsonValidationErrors(['expires_at'], 'error.details');

        $this->actingAsProfile($manager)->postJson($url, [
            'title' => 'عنوان',
            'body' => 'نص',
            'expires_at' => now()->subMinute()->toIso8601String(),
        ])->assertStatus(422)->assertJsonValidationErrors(['expires_at'], 'error.details');

        $this->assertSame(0, Announcement::query()->count());
    }

    public function test_authorization_is_mosque_scoped(): void
    {
        $manager = $this->profile();
        $own = $this->mosque('Own');
        $this->membership($manager, $own, 'content_manager');
        $other = $this->announcement($this->mosque('Other'));
        $private = $this->announcement($this->mosque('Private', 'pending'));

        $this->actingAsProfile($manager)->getJson("/api/v1/admin/announcements/{$other->id}")->assertForbidden();
        $this->actingAsProfile($manager)->postJson("/api/v1/admin/announcements/{$other->id}/archive")->assertForbidden();
        $this->actingAsProfile($manager)->patchJson("/api/v1/admin/announcements/{$other->id}", ['title' => 'x'])->assertForbidden();
        $this->actingAsProfile($manager)->getJson("/api/v1/admin/mosques/{$other->mosque_id}/announcements")->assertForbidden();
        $this->actingAsProfile($manager)->postJson("/api/v1/admin/mosques/{$other->mosque_id}/announcements", [
            'title' => 'x',
            'body' => 'y',
        ])->assertForbidden();
        $this->actingAsProfile($manager)->getJson("/api/v1/admin/announcements/{$private->id}")->assertNotFound();

        $this->flushHeaders()->getJson("/api/v1/admin/announcements/{$other->id}")->assertUnauthorized();
        $this->assertSame('published', $other->fresh()->status);
    }

    public function test_role_without_announcement_permission_and_revoked_members_are_denied(): void
    {
        $mosque = $this->mosque('Mosque');
        $announcement = $this->announcement($mosque);

        Role::query()->create(['code' => 'viewer', 'name' => 'Viewer', 'scope' => 'mosque']);
        $viewer = $this->profile();
        $this->membership($viewer, $mosque, 'viewer');
        $revoked = $this->profile();
        $this->membership($revoked, $mosque, 'content_manager', 'revoked');

        foreach ([$viewer, $revoked] as $user) {
            $this->actingAsProfile($user)->getJson("/api/v1/admin/announcements/{$announcement->id}")->assertForbidden();
            $this->actingAsProfile($user)->postJson("/api/v1/admin/announcements/{$announcement->id}/archive")->assertForbidden();
        }

        $admin = $this->platformAdmin();
        $this->actingAsProfile($admin)->getJson("/api/v1/admin/announcements/{$announcement->id}")->assertOk();
    }
}
