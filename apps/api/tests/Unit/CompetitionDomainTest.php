<?php

namespace Tests\Unit;

use App\Modules\Competitions\Domain\CompetitionStatus;
use App\Modules\Competitions\Domain\Scoring;
use App\Modules\Competitions\Domain\Shuffle;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class CompetitionDomainTest extends TestCase
{
    public function test_scheduled_competitions_open_and_close_with_the_window(): void
    {
        $starts = new DateTimeImmutable('2027-02-10T18:00:00Z');
        $ends = new DateTimeImmutable('2027-02-10T20:00:00Z');
        $at = static fn (string $time): CompetitionStatus => CompetitionStatus::effective(
            CompetitionStatus::Scheduled,
            $starts,
            $ends,
            new DateTimeImmutable($time),
        );

        $this->assertSame(CompetitionStatus::Scheduled, $at('2027-02-10T17:59:59Z'));
        $this->assertSame(CompetitionStatus::Open, $at('2027-02-10T18:00:00Z'));
        $this->assertSame(CompetitionStatus::Open, $at('2027-02-10T19:59:59Z'));
        $this->assertSame(CompetitionStatus::Closed, $at('2027-02-10T20:00:00Z'));

        // A stored status other than scheduled is never overridden by time.
        $this->assertSame(
            CompetitionStatus::Closed,
            CompetitionStatus::effective(CompetitionStatus::Closed, $starts, $ends, new DateTimeImmutable('2027-02-10T19:00:00Z')),
        );
    }

    public function test_scoring_uses_only_the_authoritative_answer_key(): void
    {
        $questions = [
            ['id' => 'q1', 'points' => '1.50', 'correct_option_id' => 'a'],
            ['id' => 'q2', 'points' => '2', 'correct_option_id' => 'c'],
            ['id' => 'q3', 'points' => '0.10', 'correct_option_id' => 'e'],
            ['id' => 'q4', 'points' => '0.20', 'correct_option_id' => 'g'],
        ];

        $result = Scoring::score($questions, ['q1' => 'a', 'q2' => 'd', 'q3' => 'e', 'q4' => null]);

        $this->assertSame('1.60', $result['score']);
        $this->assertSame('3.80', $result['max_score']);
        $this->assertTrue($result['answers']['q1']['is_correct']);
        $this->assertFalse($result['answers']['q2']['is_correct']);
        $this->assertSame('0.00', $result['answers']['q2']['awarded_points']);
        $this->assertFalse($result['answers']['q4']['is_correct']);
    }

    public function test_unanswered_questions_score_nothing_but_count_toward_the_maximum(): void
    {
        $result = Scoring::score([['id' => 'q1', 'points' => 3, 'correct_option_id' => 'a']], []);

        $this->assertSame('0.00', $result['score']);
        $this->assertSame('3.00', $result['max_score']);
        $this->assertSame([], $result['answers']);
    }

    public function test_shuffle_is_a_stable_permutation_per_seed(): void
    {
        $items = array_map(static fn (int $n): string => "item-{$n}", range(1, 20));
        $id = static fn (string $item): string => $item;

        $first = Shuffle::order($items, 'attempt-1', $id);

        $this->assertSame($first, Shuffle::order($items, 'attempt-1', $id));
        $this->assertSame($first, Shuffle::order(array_reverse($items), 'attempt-1', $id));
        $this->assertEqualsCanonicalizing($items, $first);
        $this->assertNotSame($first, Shuffle::order($items, 'attempt-2', $id));
    }
}
