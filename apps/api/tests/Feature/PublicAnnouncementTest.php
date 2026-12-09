<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithAnnouncements;
use Tests\Concerns\InteractsWithMosques;
use Tests\TestCase;

class PublicAnnouncementTest extends TestCase
{
    use InteractsWithAnnouncements;
    use InteractsWithMosques;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_only_announcements_inside_their_window_are_listed(): void
    {
        $mosque = $this->mosque('Mosque');
        $older = $this->announcement($mosque, 'published', ['title' => 'older', 'publish_at' => now()->subDays(2)]);
        $current = $this->announcement($mosque, 'published', ['title' => 'current', 'expires_at' => now()->addDay()]);
        $this->announcement($mosque, 'draft', ['title' => 'draft']);
        $this->announcement($mosque, 'archived', ['title' => 'archived']);
        $this->announcement($mosque, 'published', ['title' => 'scheduled', 'publish_at' => now()->addHour()]);
        $this->announcement($mosque, 'published', ['title' => 'expired', 'publish_at' => now()->subDays(3), 'expires_at' => now()->subMinute()]);

        $response = $this->getJson("/api/v1/mosques/{$mosque->slug}/announcements")->assertOk();

        $this->assertSame([$current->id, $older->id], array_column($response->json('data'), 'id'));
        $response->assertJsonStructure(['data' => [['id', 'title', 'body', 'publish_at', 'expires_at']], 'meta', 'links']);
        $this->assertArrayNotHasKey('status', $response->json('data.0'));
        $this->assertArrayNotHasKey('notify_followers', $response->json('data.0'));
    }

    public function test_announcement_detail_is_visible_only_inside_its_window(): void
    {
        $mosque = $this->mosque('Mosque');
        $visible = $this->announcement($mosque);
        $draft = $this->announcement($mosque, 'draft');
        $scheduled = $this->announcement($mosque, 'published', ['publish_at' => now()->addHour()]);

        $this->getJson("/api/v1/announcements/{$visible->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $visible->id)
            ->assertJsonPath('data.mosque.slug', $mosque->slug);

        $this->getJson("/api/v1/announcements/{$draft->id}")->assertNotFound();
        $this->getJson("/api/v1/announcements/{$scheduled->id}")->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');

        $this->travel(2)->hours();
        $this->getJson("/api/v1/announcements/{$scheduled->id}")->assertOk();
    }

    public function test_announcements_of_non_public_mosques_are_hidden(): void
    {
        $suspended = $this->mosque('Suspended', 'suspended');
        $announcement = $this->announcement($suspended);

        $this->getJson("/api/v1/mosques/{$suspended->slug}/announcements")->assertNotFound();
        $this->getJson("/api/v1/announcements/{$announcement->id}")->assertNotFound();
    }
}
