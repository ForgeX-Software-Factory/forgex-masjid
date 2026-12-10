<?php

namespace App\Modules\Quran\Domain;

/**
 * How completely a set of ranges covers the Qur'an: the number of distinct
 * ayahs read, the stretches never read (gaps) and the stretches read more
 * than once (overlaps), each in mushaf order.
 */
final readonly class AyahCoverage
{
    /**
     * @param  list<AyahRange>  $gaps
     * @param  list<AyahRange>  $overlaps
     */
    private function __construct(
        public int $covered,
        public array $gaps,
        public array $overlaps,
    ) {}

    /** @param  list<AyahRange>  $ranges */
    public static function of(array $ranges): self
    {
        // Sweep line over range starts (+1) and the position after each end (-1).
        $events = [];
        foreach ($ranges as $range) {
            $events[$range->start] = ($events[$range->start] ?? 0) + 1;
            $events[$range->end + 1] = ($events[$range->end + 1] ?? 0) - 1;
        }
        $events[1] ??= 0;
        $events[QuranStructure::TOTAL_AYAHS + 1] ??= 0;
        ksort($events);

        $covered = 0;
        $gaps = [];
        $overlaps = [];
        $depth = 0;
        $positions = array_keys($events);
        foreach ($positions as $i => $position) {
            $depth += $events[$position];
            $next = $positions[$i + 1] ?? null;
            if ($next === null || $position > QuranStructure::TOTAL_AYAHS) {
                break;
            }
            $end = min($next - 1, QuranStructure::TOTAL_AYAHS);
            if ($depth === 0) {
                self::append($gaps, $position, $end);
            } else {
                $covered += $end - $position + 1;
                if ($depth > 1) {
                    self::append($overlaps, $position, $end);
                }
            }
        }

        return new self($covered, $gaps, $overlaps);
    }

    public function isComplete(): bool
    {
        return $this->gaps === [] && $this->overlaps === [];
    }

    /** @param  list<AyahRange>  $list */
    private static function append(array &$list, int $start, int $end): void
    {
        $last = array_key_last($list);
        if ($last !== null && $list[$last]->end + 1 === $start) {
            $list[$last] = new AyahRange($list[$last]->start, $end);

            return;
        }
        $list[] = new AyahRange($start, $end);
    }
}
