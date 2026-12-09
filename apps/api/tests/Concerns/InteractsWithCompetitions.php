<?php

namespace Tests\Concerns;

use App\Models\Competition;
use App\Models\CompetitionQuestion;
use App\Models\Mosque;

trait InteractsWithCompetitions
{
    public const SECRET_EXPLANATION = 'EXPLANATION-SHOULD-STAY-HIDDEN';

    /**
     * A competition. By default it is scheduled and open now (started an hour
     * ago, ends in an hour) with no questions.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function competition(Mosque $mosque, string $status = 'scheduled', array $attributes = []): Competition
    {
        $competition = new Competition([
            'title' => 'مسابقة رمضان',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
            'max_attempts' => 1,
            ...$attributes,
        ]);
        $competition->mosque_id = $mosque->getKey();
        $competition->status = $status;
        $competition->published_at = $status === 'draft' ? null : now()->subHours(2);
        $competition->save();

        return $competition;
    }

    /**
     * Adds a question whose option at [$correctIndex] is correct.
     *
     * @param  list<string>  $options
     */
    protected function question(
        Competition $competition,
        int $correctIndex = 0,
        string|int $points = 1,
        array $options = ['أ', 'ب', 'ج'],
        string $type = 'single_choice',
    ): CompetitionQuestion {
        $question = new CompetitionQuestion([
            'question_text' => 'سؤال '.($competition->questions()->count() + 1),
            'question_type' => $type,
            'points' => $points,
            'display_order' => $competition->questions()->count() + 1,
            'explanation' => self::SECRET_EXPLANATION,
        ]);
        $question->competition_id = $competition->getKey();
        $question->save();

        foreach ($options as $index => $text) {
            $question->options()->create([
                'option_text' => $text,
                'display_order' => $index + 1,
                'is_correct' => $index === $correctIndex,
            ]);
        }

        return $question->load('options');
    }

    protected function correctOption(CompetitionQuestion $question): string
    {
        return (string) $question->options->firstWhere('is_correct', true)?->getKey();
    }

    protected function wrongOption(CompetitionQuestion $question): string
    {
        return (string) $question->options->firstWhere('is_correct', false)?->getKey();
    }
}
