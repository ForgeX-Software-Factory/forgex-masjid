<?php

namespace App\Modules\Competitions\Application;

use App\Models\Competition;
use App\Models\CompetitionAnswer;
use App\Models\CompetitionAttempt;
use App\Models\CompetitionQuestion;
use App\Models\UserProfile;
use App\Modules\Competitions\Domain\AttemptStatus;
use App\Modules\Competitions\Domain\Scoring;
use App\Modules\SharedKernel\Domain\DomainRuleViolation;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Attempt model (ADR-011):
 * - Starting returns the caller's unfinished attempt if there is one, otherwise
 *   creates the next attempt while the competition is open and the limit allows.
 * - Answers are saved (selected option ids only) any number of times while the
 *   attempt is in progress and the competition is open.
 * - Submitting scores the attempt on the server and is idempotent; a submitted
 *   attempt is never modified.
 * All windows use server time.
 */
class Participation
{
    /** @return array{attempt: CompetitionAttempt, created: bool} */
    public function start(UserProfile $user, Competition $competition): array
    {
        try {
            return DB::transaction(function () use ($user, $competition): array {
                // Serialize attempt creation per participant.
                UserProfile::query()->lockForUpdate()->findOrFail($user->getKey());
                $competition = Competition::query()->findOrFail($competition->getKey());

                $current = $this->inProgress($user, $competition);
                if ($current !== null) {
                    $this->assertOpen($competition);

                    return ['attempt' => $current, 'created' => false];
                }

                $this->assertOpen($competition);

                $used = $competition->attempts()->where('user_profile_id', $user->getKey())->max('attempt_number') ?? 0;
                if ($used >= $competition->max_attempts) {
                    throw new DomainRuleViolation('ATTEMPT_LIMIT_REACHED', 'You have used all attempts for this competition.');
                }

                $attempt = new CompetitionAttempt;
                $attempt->competition_id = $competition->getKey();
                $attempt->user_profile_id = $user->getKey();
                $attempt->attempt_number = $used + 1;
                $attempt->status = AttemptStatus::InProgress->value;
                $attempt->started_at = now();
                $attempt->save();

                return ['attempt' => $attempt, 'created' => true];
            });
        } catch (UniqueConstraintViolationException) {
            // A concurrent request created the attempt first: return that one.
            $current = $this->inProgress($user, $competition);
            if ($current === null) {
                throw new DomainRuleViolation('ATTEMPT_LIMIT_REACHED', 'You have used all attempts for this competition.');
            }

            return ['attempt' => $current, 'created' => false];
        }
    }

    /**
     * @param  list<array{question_id: string, selected_option_id: ?string}>  $answers
     */
    public function saveAnswers(CompetitionAttempt $attempt, array $answers): CompetitionAttempt
    {
        return DB::transaction(function () use ($attempt, $answers): CompetitionAttempt {
            $attempt = CompetitionAttempt::query()->lockForUpdate()->findOrFail($attempt->getKey());
            $this->assertInProgress($attempt);
            $this->assertOpen($attempt->competition);

            $this->store($attempt, $answers);

            return $attempt;
        });
    }

    /**
     * @param  list<array{question_id: string, selected_option_id: ?string}>  $answers  Optional final answers.
     */
    public function submit(CompetitionAttempt $attempt, array $answers = []): CompetitionAttempt
    {
        return DB::transaction(function () use ($attempt, $answers): CompetitionAttempt {
            $attempt = CompetitionAttempt::query()->lockForUpdate()->findOrFail($attempt->getKey());

            if ($attempt->statusEnum() === AttemptStatus::Submitted) {
                return $attempt;
            }
            $this->assertInProgress($attempt);
            $this->assertOpen($attempt->competition);

            $this->store($attempt, $answers);

            $questions = $attempt->competition->questions()->with('options')->get();
            $selected = $attempt->answers()->pluck('selected_option_id', 'question_id')->all();
            $result = Scoring::score(
                $questions->map(fn (CompetitionQuestion $question): array => [
                    'id' => $question->getKey(),
                    'points' => $question->points,
                    'correct_option_id' => $question->correctOptionId(),
                ])->all(),
                $selected,
            );

            foreach ($result['answers'] as $questionId => $outcome) {
                $attempt->answers()->where('question_id', $questionId)->update($outcome);
            }

            $attempt->status = AttemptStatus::Submitted->value;
            $attempt->submitted_at = now();
            $attempt->score = $result['score'];
            $attempt->max_score = $result['max_score'];
            $attempt->save();

            return $attempt;
        });
    }

    private function inProgress(UserProfile $user, Competition $competition): ?CompetitionAttempt
    {
        return $competition->attempts()
            ->where('user_profile_id', $user->getKey())
            ->where('status', AttemptStatus::InProgress->value)
            ->first();
    }

    private function assertOpen(Competition $competition): void
    {
        if (! $competition->isOpen()) {
            throw new DomainRuleViolation('COMPETITION_NOT_OPEN', 'The competition is not open for answers.');
        }
    }

    private function assertInProgress(CompetitionAttempt $attempt): void
    {
        if ($attempt->statusEnum() !== AttemptStatus::InProgress) {
            throw new DomainRuleViolation('ATTEMPT_ALREADY_SUBMITTED', 'This attempt has already been submitted.');
        }
    }

    /**
     * Upserts answers after checking every question and option belongs to the competition.
     *
     * @param  list<array{question_id: string, selected_option_id: ?string}>  $answers
     */
    private function store(CompetitionAttempt $attempt, array $answers): void
    {
        if ($answers === []) {
            return;
        }

        $questions = $attempt->competition->questions()->with('options')->get()->keyBy('id');
        $errors = [];

        foreach ($answers as $index => $answer) {
            $question = $questions->get($answer['question_id']);
            if ($question === null) {
                $errors["answers.{$index}.question_id"] = ['The question does not belong to this competition.'];

                continue;
            }
            $option = $answer['selected_option_id'] ?? null;
            if ($option !== null && ! $question->options->contains('id', $option)) {
                $errors["answers.{$index}.selected_option_id"] = ['The option does not belong to this question.'];
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        foreach ($answers as $answer) {
            $row = CompetitionAnswer::query()
                ->where('attempt_id', $attempt->getKey())
                ->where('question_id', $answer['question_id'])
                ->first() ?? new CompetitionAnswer;
            $row->attempt_id = $attempt->getKey();
            $row->question_id = $answer['question_id'];
            $row->selected_option_id = $answer['selected_option_id'] ?? null;
            $row->is_correct = null;
            $row->awarded_points = 0;
            $row->answered_at = now();
            $row->save();
        }
    }
}
