<?php

namespace Tests\Unit;

use App\Modules\Announcements\Domain\AnnouncementStatus;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class AnnouncementStatusTest extends TestCase
{
    public function test_effective_status_follows_the_publication_window(): void
    {
        $now = CarbonImmutable::parse('2027-03-01T12:00:00Z');
        $published = AnnouncementStatus::Published;

        $this->assertSame(AnnouncementStatus::Published, AnnouncementStatus::effective($published, null, null, $now));
        $this->assertSame(AnnouncementStatus::Scheduled, AnnouncementStatus::effective($published, $now->addSecond(), null, $now));
        $this->assertSame(AnnouncementStatus::Published, AnnouncementStatus::effective($published, $now, $now->addDay(), $now));
        $this->assertSame(AnnouncementStatus::Expired, AnnouncementStatus::effective($published, $now->subDay(), $now, $now));
        $this->assertSame(AnnouncementStatus::Draft, AnnouncementStatus::effective(AnnouncementStatus::Draft, $now->subDay(), null, $now));
        $this->assertSame(AnnouncementStatus::Archived, AnnouncementStatus::effective(AnnouncementStatus::Archived, $now->subDay(), null, $now));
    }

    public function test_only_draft_published_and_archived_are_stored(): void
    {
        $this->assertSame(['draft', 'published', 'archived'], AnnouncementStatus::storedValues());
    }
}
