<?php

namespace App\Modules\Ramadan\Domain;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/**
 * Maps between season day numbers and calendar dates. Pure domain logic:
 * "today" is always evaluated in the season's IANA timezone, never the
 * server's or the device's.
 */
final class SeasonCalendar
{
    private readonly DateTimeImmutable $start;

    private readonly DateTimeImmutable $end;

    public function __construct(string $startDate, string $endDate, private readonly string $timezone)
    {
        $zone = new DateTimeZone($timezone);
        $this->start = self::parseDate($startDate, $zone);
        $this->end = self::parseDate($endDate, $zone);

        if ($this->end < $this->start) {
            throw new InvalidArgumentException('The season ends before it starts.');
        }
    }

    public function dayCount(): int
    {
        return (int) $this->start->diff($this->end)->days + 1;
    }

    public function contains(int $dayNumber): bool
    {
        return $dayNumber >= 1 && $dayNumber <= $this->dayCount();
    }

    public function dateFor(int $dayNumber): string
    {
        if (! $this->contains($dayNumber)) {
            throw new InvalidArgumentException("Day {$dayNumber} is outside the season.");
        }

        return $this->start->modify('+'.($dayNumber - 1).' days')->format('Y-m-d');
    }

    /** The local calendar date in the season timezone at the given instant. */
    public function localDate(DateTimeImmutable $instant): string
    {
        return $instant->setTimezone(new DateTimeZone($this->timezone))->format('Y-m-d');
    }

    /** The season day number at the given instant, or null outside the season. */
    public function dayNumberAt(DateTimeImmutable $instant): ?int
    {
        $local = self::parseDate($this->localDate($instant), new DateTimeZone($this->timezone));

        if ($local < $this->start || $local > $this->end) {
            return null;
        }

        return (int) $this->start->diff($local)->days + 1;
    }

    private static function parseDate(string $date, DateTimeZone $zone): DateTimeImmutable
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $zone);

        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException("Invalid date: {$date}");
        }

        return $parsed;
    }
}
