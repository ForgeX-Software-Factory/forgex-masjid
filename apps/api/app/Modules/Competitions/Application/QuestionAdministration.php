<?php

namespace App\Modules\Competitions\Application;

use App\Models\Competition;
use App\Models\CompetitionQuestion;
use App\Models\UserProfile;
use App\Modules\Audit\Application\AuditLogger;
use App\Modules\SharedKernel\Domain\DomainRuleViolation;
use Illuminate\Support\Facades\DB;

/**
 * Question and option management for draft competitions. Options are
 * replaced as a whole so a question always has exactly one correct option.
 */
class QuestionAdministration
{
    public const MAX_QUESTIONS = 200;

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $attributes  Validated question with `options`.
     */
    public function create(UserProfile $actor, Competition $competition, array $attributes): CompetitionQuestion
    {
        return DB::transaction(function () use ($actor, $competition, $attributes): CompetitionQuestion {
            $competition = $this->lockDraft($competition);

            $count = $competition->questions()->count();
            if ($count >= self::MAX_QUESTIONS) {
                throw new DomainRuleViolation('TOO_MANY_QUESTIONS', 'A competition can have at most '.self::MAX_QUESTIONS.' questions.');
            }

            $question = new CompetitionQuestion($this->questionFields($attributes));
            $question->competition_id = $competition->getKey();
            $question->display_order = ((int) $competition->questions()->max('display_order')) + 1;
            $question->save();
            $this->replaceOptions($question, $attributes['options']);

            $this->audit->record($actor, 'competition.question_created', 'competition_question', $question->getKey(), $competition->mosque_id);

            return $question->load('options');
        });
    }

    /**
     * @param  array<string, mixed>  $changes  Validated fields; `options`, when present, replaces all options.
     */
    public function update(UserProfile $actor, CompetitionQuestion $question, array $changes): CompetitionQuestion
    {
        return DB::transaction(function () use ($actor, $question, $changes): CompetitionQuestion {
            $competition = $this->lockDraft($question->competition);
            $question = CompetitionQuestion::query()->lockForUpdate()->findOrFail($question->getKey());

            $question->fill($this->questionFields($changes))->save();
            if (array_key_exists('options', $changes)) {
                $this->replaceOptions($question, $changes['options']);
            }

            $this->audit->record($actor, 'competition.question_updated', 'competition_question', $question->getKey(), $competition->mosque_id);

            return $question->load('options');
        });
    }

    public function delete(UserProfile $actor, CompetitionQuestion $question): void
    {
        DB::transaction(function () use ($actor, $question): void {
            $competition = $this->lockDraft($question->competition);
            $question->delete();

            $this->audit->record($actor, 'competition.question_deleted', 'competition_question', $question->getKey(), $competition->mosque_id);
        });
    }

    /**
     * @param  list<string>  $questionIds  Every question of the competition, in the new order.
     */
    public function reorder(UserProfile $actor, Competition $competition, array $questionIds): void
    {
        DB::transaction(function () use ($actor, $competition, $questionIds): void {
            $competition = $this->lockDraft($competition);
            $existing = $competition->questions()->pluck('id')->all();

            if (count($questionIds) !== count($existing) || array_diff($existing, $questionIds) !== []) {
                throw new DomainRuleViolation('QUESTION_ORDER_MISMATCH', 'The new order must list every question exactly once.');
            }

            foreach (array_values($questionIds) as $index => $id) {
                CompetitionQuestion::query()->whereKey($id)->update(['display_order' => $index + 1]);
            }

            $this->audit->record($actor, 'competition.questions_reordered', 'competition', $competition->getKey(), $competition->mosque_id);
        });
    }

    private function lockDraft(Competition $competition): Competition
    {
        $competition = Competition::query()->lockForUpdate()->findOrFail($competition->getKey());
        CompetitionGuards::assertDraft($competition);

        return $competition;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function questionFields(array $attributes): array
    {
        return array_intersect_key($attributes, array_flip(['question_text', 'question_type', 'points', 'explanation']));
    }

    /**
     * @param  list<array{option_text: string, is_correct: bool}>  $options
     */
    private function replaceOptions(CompetitionQuestion $question, array $options): void
    {
        $question->options()->delete();

        foreach (array_values($options) as $index => $option) {
            $question->options()->create([
                'option_text' => $option['option_text'],
                'is_correct' => (bool) $option['is_correct'],
                'display_order' => $index + 1,
            ]);
        }
    }
}
