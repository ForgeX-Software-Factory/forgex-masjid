<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Mosque;
use App\Models\NotificationDelivery;
use App\Models\UserProfile;
use App\Modules\Notifications\Application\AnnouncementCampaigns;
use App\Modules\Notifications\Application\DeliverAnnouncementPush;
use App\Modules\Notifications\Application\Jobs\SendAnnouncementCampaign;
use App\Modules\Notifications\Application\Jobs\SendPushDelivery;
use App\Modules\Notifications\Application\PushGateway;
use App\Modules\Notifications\Domain\PushResult;
use App\Modules\Notifications\Infrastructure\DisabledPushGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\Concerns\FakePushGateway;
use Tests\Concerns\InteractsWithAnnouncements;
use Tests\Concerns\InteractsWithMosques;
use Tests\TestCase;

class AnnouncementNotificationTest extends TestCase
{
    use InteractsWithAnnouncements;
    use InteractsWithMosques;
    use RefreshDatabase;

    private FakePushGateway $push;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->fakeSupabaseVerifier();
        $this->push = new FakePushGateway;
        $this->app->instance(PushGateway::class, $this->push);
    }

    public function test_publishing_with_notification_queues_the_campaign_once(): void
    {
        Queue::fake();
        $manager = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($manager, $mosque, 'content_manager');
        $draft = $this->announcement($mosque, 'draft', ['publish_at' => null, 'notify_followers' => true]);
        $silent = $this->announcement($mosque, 'draft', ['publish_at' => null]);

        $this->actingAsProfile($manager)->postJson("/api/v1/admin/announcements/{$draft->id}/publish")->assertOk()
            ->assertJsonPath('data.notification_dispatched_at', now()->toIso8601String());
        $this->actingAsProfile($manager)->postJson("/api/v1/admin/announcements/{$draft->id}/publish")->assertOk();
        $this->actingAsProfile($manager)->postJson("/api/v1/admin/announcements/{$silent->id}/publish")->assertOk();
        $this->artisan('notifications:dispatch-due')->assertSuccessful();

        Queue::assertPushed(SendAnnouncementCampaign::class, 1);
        Queue::assertPushed(SendAnnouncementCampaign::class, fn (SendAnnouncementCampaign $job) => $job->announcementId === $draft->id);
    }

    public function test_scheduled_announcement_is_notified_when_its_publish_time_arrives(): void
    {
        Queue::fake();
        $announcement = $this->announcement($this->mosque('Mosque'), 'published', [
            'publish_at' => now()->addMinutes(30),
            'notify_followers' => true,
        ]);

        $this->artisan('notifications:dispatch-due')->assertSuccessful();
        Queue::assertNothingPushed();

        $this->travel(31)->minutes();
        $this->artisan('notifications:dispatch-due')->assertSuccessful();
        $this->artisan('notifications:dispatch-due')->assertSuccessful();

        Queue::assertPushed(SendAnnouncementCampaign::class, 1);
        $this->assertNotNull($announcement->fresh()->notification_dispatched_at);
    }

    public function test_announcement_that_expired_before_dispatch_is_not_notified(): void
    {
        Queue::fake();
        $this->announcement($this->mosque('Mosque'), 'published', [
            'publish_at' => now()->subDays(2),
            'expires_at' => now()->subDay(),
            'notify_followers' => true,
        ]);

        $this->artisan('notifications:dispatch-due')->assertSuccessful();

        Queue::assertNothingPushed();
    }

    public function test_a_queueing_failure_does_not_roll_back_publication(): void
    {
        $manager = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($manager, $mosque, 'content_manager');
        $draft = $this->announcement($mosque, 'draft', ['publish_at' => null, 'notify_followers' => true]);

        $this->app->instance(AnnouncementCampaigns::class, new class extends AnnouncementCampaigns
        {
            public function dispatchIfDue(Announcement $announcement): bool
            {
                throw new RuntimeException('Queue is down.');
            }
        });

        $this->actingAsProfile($manager)->postJson("/api/v1/admin/announcements/{$draft->id}/publish")
            ->assertOk()->assertJsonPath('data.status', 'published');
        $this->assertSame('published', $draft->fresh()->status);
        $this->assertNull($draft->fresh()->notification_dispatched_at);
    }

    public function test_campaign_reaches_followers_with_active_devices_once(): void
    {
        $mosque = $this->mosque('Mosque');
        $announcement = $this->announcement($mosque, 'published', ['notify_followers' => true]);
        $follower = $this->follower($mosque);
        $twoDevices = $this->follower($mosque);
        $this->deviceToken($twoDevices);
        $revokedOnly = $this->profile();
        $this->follow($revokedOnly, $mosque);
        $this->deviceToken($revokedOnly, revoked: true);
        $noDevice = $this->profile();
        $this->follow($noDevice, $mosque);
        $this->deviceToken($this->profile()); // Not a follower.

        (new SendAnnouncementCampaign($announcement->id))->handle($this->push);
        (new SendAnnouncementCampaign($announcement->id))->handle($this->push); // Re-run: no duplicates.

        $this->assertEqualsCanonicalizing(
            [$follower->id, $twoDevices->id],
            NotificationDelivery::query()->pluck('user_profile_id')->all(),
        );
        $this->assertSame(['sent'], NotificationDelivery::query()->distinct()->pluck('status')->all());
        $this->assertCount(3, $this->push->sent); // One per active device, each only once.

        $message = $this->push->sent[0]['message'];
        $this->assertSame(['type' => 'announcement', 'announcement_id' => $announcement->id, 'mosque_slug' => $mosque->slug], $message->data);
        $this->assertStringContainsString($announcement->title, $message->title);
    }

    public function test_campaign_is_skipped_when_push_is_not_configured_or_announcement_was_archived(): void
    {
        $mosque = $this->mosque('Mosque');
        $this->follower($mosque);
        $announcement = $this->announcement($mosque, 'published', ['notify_followers' => true]);

        (new SendAnnouncementCampaign($announcement->id))->handle(new DisabledPushGateway);
        $this->assertSame(0, NotificationDelivery::query()->count());

        $announcement->status = 'archived';
        $announcement->save();
        (new SendAnnouncementCampaign($announcement->id))->handle($this->push);
        $this->assertSame(0, NotificationDelivery::query()->count());
    }

    public function test_invalid_tokens_are_revoked_and_the_delivery_fails(): void
    {
        $mosque = $this->mosque('Mosque');
        $user = $this->follower($mosque, 'stale-token-'.str_repeat('x', 20));
        $announcement = $this->announcement($mosque, 'published', ['notify_followers' => true]);
        $this->push->results = [PushResult::invalidToken('unregistered')];

        (new SendAnnouncementCampaign($announcement->id))->handle($this->push);

        $delivery = NotificationDelivery::query()->sole();
        $this->assertSame('failed', $delivery->status);
        $this->assertSame('unregistered', $delivery->failure_reason);
        $this->assertNotNull($user->deviceTokens()->sole()->revoked_at);
    }

    public function test_transient_failures_are_retried_then_marked_failed(): void
    {
        $mosque = $this->mosque('Mosque');
        $this->follower($mosque);
        $announcement = $this->announcement($mosque, 'published', ['notify_followers' => true]);
        $this->push->results = array_fill(0, 5, PushResult::transient('unavailable'));
        Queue::fake();
        (new SendAnnouncementCampaign($announcement->id))->handle($this->push);
        $delivery = NotificationDelivery::query()->sole();
        $deliver = app(DeliverAnnouncementPush::class);

        $this->assertSame(DeliverAnnouncementPush::RETRY, $deliver->handle($delivery->id));
        $this->assertSame(DeliverAnnouncementPush::RETRY, $deliver->handle($delivery->id));
        $this->assertSame('queued', $delivery->fresh()->status);
        $this->assertSame(DeliverAnnouncementPush::DONE, $deliver->handle($delivery->id));

        $delivery->refresh();
        $this->assertSame('failed', $delivery->status);
        $this->assertSame('unavailable', $delivery->failure_reason);
        $this->assertSame(DeliverAnnouncementPush::MAX_ATTEMPTS, $delivery->attempts);
        $this->assertCount(3, $this->push->sent);
    }

    public function test_job_releases_a_transient_failure_for_retry(): void
    {
        $mosque = $this->mosque('Mosque');
        $this->follower($mosque);
        $announcement = $this->announcement($mosque, 'published', ['notify_followers' => true]);
        Queue::fake();
        (new SendAnnouncementCampaign($announcement->id))->handle($this->push);
        Queue::assertPushed(SendPushDelivery::class, 1);
        $this->push->results = [PushResult::transient('unavailable')];

        $job = (new SendPushDelivery(NotificationDelivery::query()->sole()->id))->withFakeQueueInteractions();
        $job->handle(app(DeliverAnnouncementPush::class));

        $job->assertReleased(delay: DeliverAnnouncementPush::RETRY_DELAYS[0]);
    }

    public function test_a_claimed_or_finished_delivery_is_not_sent_again(): void
    {
        $mosque = $this->mosque('Mosque');
        $this->follower($mosque);
        $announcement = $this->announcement($mosque, 'published', ['notify_followers' => true]);
        Queue::fake();
        (new SendAnnouncementCampaign($announcement->id))->handle($this->push);
        $delivery = NotificationDelivery::query()->sole();
        $deliver = app(DeliverAnnouncementPush::class);

        // Another worker holds a fresh claim.
        NotificationDelivery::query()->whereKey($delivery->id)->update(['claimed_at' => now()]);
        $deliver->handle($delivery->id);
        $this->assertCount(0, $this->push->sent);

        // The claim is stale (worker crashed): it can be retaken.
        $this->travel(DeliverAnnouncementPush::CLAIM_TIMEOUT_MINUTES + 1)->minutes();
        $deliver->handle($delivery->id);
        $this->assertCount(1, $this->push->sent);
        $this->assertSame('sent', $delivery->fresh()->status);

        $deliver->handle($delivery->id);
        $this->assertCount(1, $this->push->sent);
    }

    public function test_stale_queued_deliveries_are_requeued_by_the_scheduler(): void
    {
        $mosque = $this->mosque('Mosque');
        $this->follower($mosque);
        $announcement = $this->announcement($mosque, 'published', ['notify_followers' => true]);
        Queue::fake();
        (new SendAnnouncementCampaign($announcement->id))->handle($this->push);
        Queue::assertPushed(SendPushDelivery::class, 1);

        $this->travel(AnnouncementCampaigns::STALE_DELIVERY_MINUTES + 1)->minutes();
        $this->artisan('notifications:dispatch-due')->assertSuccessful();

        Queue::assertPushed(SendPushDelivery::class, 2);
    }

    public function test_delivery_fails_when_the_announcement_is_no_longer_visible(): void
    {
        $mosque = $this->mosque('Mosque');
        $this->follower($mosque);
        $announcement = $this->announcement($mosque, 'published', ['notify_followers' => true]);
        Queue::fake();
        (new SendAnnouncementCampaign($announcement->id))->handle($this->push);
        $announcement->status = 'archived';
        $announcement->save();

        app(DeliverAnnouncementPush::class)->handle(NotificationDelivery::query()->sole()->id);

        $this->assertSame('announcement_unavailable', NotificationDelivery::query()->sole()->failure_reason);
        $this->assertCount(0, $this->push->sent);
    }

    public function test_admin_sees_delivery_counts(): void
    {
        $manager = $this->profile();
        $mosque = $this->mosque('Mosque');
        $this->membership($manager, $mosque, 'content_manager');
        $this->follower($mosque);
        $this->follower($mosque, 'bad-token-'.str_repeat('y', 20));
        $announcement = $this->announcement($mosque, 'published', ['notify_followers' => true]);
        $this->push->results = [PushResult::sent('projects/p/messages/1'), PushResult::invalidToken('unregistered')];

        (new SendAnnouncementCampaign($announcement->id))->handle($this->push);

        $this->actingAsProfile($manager)->getJson("/api/v1/admin/announcements/{$announcement->id}")
            ->assertOk()->assertJsonPath('data.notifications', ['queued' => 0, 'sent' => 1, 'failed' => 1]);
    }

    private function follower(Mosque $mosque, ?string $token = null): UserProfile
    {
        $user = $this->profile();
        $this->follow($user, $mosque);
        $this->deviceToken($user, $token);

        return $user;
    }
}
