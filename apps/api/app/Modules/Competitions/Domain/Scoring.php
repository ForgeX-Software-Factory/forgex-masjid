<?php

namespace App\Modules\Competitions\Domain;

/**
 * Server-side scoring. Inputs are the authoritative questions loaded from the
 * database and the option ids the participant selected; nothing the client
 * claims about correctness or points is used.
 *
 * Points are handled in hundredths to avoid floating-point drift.
 */
final class Scoring
{
    /**
     * @param  list<array{id: string, points: string|int|float, correct_option_id: ?string}>  $questions
     * @param  array<string, ?string>  $selected  question id => selected option id
     * @return array{score: string, max_score: string, answers: array<string, array{is_correct: bool, awarded_points: string}>}
     */
    public static function score(array $questions, array $selected): array
    {
        $score = 0;
        $max = 0;
        $answers = [];

        foreach ($questions as $question) {
            $points = self::hundredths($question['points']);
            $max += $points;

            if (! array_key_exists($question['id'], $selected)) {
                continue;
            }

            $choice = $selected[$question['id']];
            $correct = $choice !== null && $choice === $question['correct_option_id'];
            $awarded = $correct ? $points : 0;
            $score += $awarded;
            $answers[$question['id']] = ['is_correct' => $correct, 'awarded_points' => self::format($awarded)];
        }

        return ['score' => self::format($score), 'max_score' => self::format($max), 'answers' => $answers];
    }

    private static function hundredths(string|int|float $points): int
    {
        return (int) round(((float) $points) * 100);
    }

    private static function format(int $hundredths): string
    {
        return number_format($hundredths / 100, 2, '.', '');
    }
}
