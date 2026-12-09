<?php

namespace Tests\Unit;

use App\Modules\Ramadan\Application\ScheduleItemOrdering;
use App\Modules\Ramadan\Domain\SeasonCalendar;
use App\Modules\Ramadan\Domain\SeasonStatus;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SeasonCalendarTest extends TestCase
{
    public function test_maps_day_numbers_to_dates_including_month_boundaries(): void
    {
        $calendar = new SeasonCalendar('2027-02-08', '2027-03-09', 'Asia/Riyadh');

        $this->assertSame(30, $calendar->dayCount());
        $this->assertSame('2027-02-08', $calendar->dateFor(1));
        $this->assertSame('2027-03-01', $calendar->dateFor(22));
        $this->assertSame('2027-03-09', $calendar->dateFor(30));
        $this->assertFalse($calendar->contains(0));
        $this->assertFalse($calendar->contains(31));
    }

    public function test_rejects_days_outside_the_season(): void
    {
        $calendar = new SeasonCalendar('2027-02-08', '2027-02-10', 'Asia/Riyadh');

        $this->expectException(InvalidArgumentException::class);
        $calendar->dateFor(4);
    }

    public function test_rejects_a_season_that_ends_before_it_starts(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new SeasonCalendar('2027-02-10', '2027-02-08', 'Asia/Riyadh');
    }

    /**
     * @return array<string, array{string, string, ?int, string}>
     */
    public static function instants(): array
    {
        return [
            // 20:59 UTC is 23:59 in Riyadh (UTC+3): still the day before the season.
            'riyadh just before first midnight' => ['2027-02-07T20:59:00Z', 'Asia/Riyadh', null, '2027-02-07'],
            // 21:00 UTC is midnight in Riyadh: day 1 starts although UTC is still Feb 7.
            'riyadh at first midnight' => ['2027-02-07T21:00:00Z', 'Asia/Riyadh', 1, '2027-02-08'],
            'riyadh last day' => ['2027-03-20T20:59:59Z', 'Asia/Riyadh', 41, '2027-03-20'],
            'riyadh after season' => ['2027-03-20T21:00:00Z', 'Asia/Riyadh', null, '2027-03-21'],
            // The same instant is still the previous day west of UTC.
            'new york same instant' => ['2027-02-08T03:00:00Z', 'America/New_York', null, '2027-02-07'],
            // Across the US daylight-saving change on 2027-03-14 days still advance by one.
            'new york after dst change' => ['2027-03-14T12:00:00Z', 'America/New_York', 35, '2027-03-14'],
            'kiritimati utc+14' => ['2027-02-07T10:00:00Z', 'Pacific/Kiritimati', 1, '2027-02-08'],
        ];
    }

    #[DataProvider('instants')]
    public function test_today_is_evaluated_in_the_season_timezone(string $instant, string $timezone, ?int $day, string $localDate): void
    {
        $calendar = new SeasonCalendar('2027-02-08', '2027-03-20', $timezone);
        $at = new DateTimeImmutable($instant);

        $this->assertSame($localDate, $calendar->localDate($at));
        $this->assertSame($day, $calendar->dayNumberAt($at));
    }

    public function test_seasons_only_move_forward(): void
    {
        $this->assertTrue(SeasonStatus::Draft->canTransitionTo(SeasonStatus::Published));
        $this->assertTrue(SeasonStatus::Published->canTransitionTo(SeasonStatus::Archived));
        $this->assertFalse(SeasonStatus::Draft->canTransitionTo(SeasonStatus::Archived));
        $this->assertFalse(SeasonStatus::Published->canTransitionTo(SeasonStatus::Draft));
        $this->assertFalse(SeasonStatus::Archived->canTransitionTo(SeasonStatus::Published));
        $this->assertFalse(SeasonStatus::Draft->isPublic());
        $this->assertTrue(SeasonStatus::Archived->isPublic());
    }

    public function test_missing_display_orders_fill_free_positions_per_day(): void
    {
        $items = ScheduleItemOrdering::assign([
            ['day_number' => 1],
            ['day_number' => 1, 'display_order' => 0],
            ['day_number' => 2],
            ['day_number' => 1],
        ]);

        $this->assertSame([1, 0, 0, 2], array_column($items, 'display_order'));
    }
}
