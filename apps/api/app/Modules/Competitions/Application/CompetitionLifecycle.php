<?php

namespace App\Modules\Competitions\Application;

use App\Models\Competition;
use App\Models\UserProfile;
use App\Modules\Audit\Application\AuditLogger;
use App\Modules\Competitions\Domain\CompetitionStatus;
use App\Modules\SharedKernel\Domain\DomainRuleViolation;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Admin lifecycle transitions. Each runs under a row lock and is idempotent
 * when the competition is already in the target state.
 *
 *   draft --publish--> scheduled (open while now is in the window)
 *   scheduled --unpublish--> draft      (before start, no attempts)
 *   scheduled --close--> closed         (early close; in-progress attempts are not scored)
 *   closed (or window ended) --publish-results--> results_published
 *   draft | closed | results_published --archive--> archived
 */
class CompetitionLifecycle
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function publish(UserProfile $actor, Competition $competition): Competition
    {
        return $this->transition($actor, $competition, 'published', function (Competition $competition): bool {
            if ($competition->storedStatus() === CompetitionStatus::Scheduled) {
                return false;
            }
            $this->expect($competition, [CompetitionStatus::Draft]);

            $questions = $competition->questions()->with('options')->get();
            if ($questions->isEmpty()) {
                throw new DomainRuleViolation('COMPETITION_NOT_READY', 'Add at least one question before publishing.');
            }
            foreach ($questions as $question) {
                if ($question->options->where('is_correct', true)->count() !== 1) {
                    throw new DomainRuleViolation('COMPETITION_NOT_READY', 'Every question needs exactly one correct option.');
                }
            }
            if ((float) $questions->sum('points') <= 0) {
                throw new DomainRuleViolation('COMPETITION_NOT_READY', 'The competition must be worth more than zero points.');
            }
            if ($competition->ends_at <= now()) {
                throw new DomainRuleViolation('COMPETITION_NOT_READY', 'The competition window has already ended.');
            }

            $competition->status = CompetitionStatus::Scheduled->value;
            $competition->published_at = now();

            return true;
        });
    }

    public function unpublish(UserProfile $actor, Competition $competition): Competition
    {
        return $this->transition($actor, $competition, 'unpublished', function (Competition $competition): bool {
            if ($competition->storedStatus() === CompetitionStatus::Draft) {
                return false;
            }
            $this->expect($competition, [CompetitionStatus::Scheduled]);

            if ($competition->starts_at <= now() || $competition->attempts()->exists()) {
                throw new DomainRuleViolation('COMPETITION_STARTED', 'A competition cannot be unpublished after it has started.');
            }

            $competition->status = CompetitionStatus::Draft->value;
            $competition->published_at = null;

            return true;
        });
    }

    public function close(UserProfile $actor, Competition $competition): Competition
    {
        return $this->transition($actor, $competition, 'closed', function (Competition $competition): bool {
            if ($competition->storedStatus() === CompetitionStatus::Closed) {
                return false;
            }
            $this->expect($competition, [CompetitionStatus::Scheduled]);

            $competition->status = CompetitionStatus::Closed->value;
            $competition->closed_at = now();

            return true;
        });
    }

    public function publishResults(UserProfile $actor, Competition $competition): Competition
    {
        return $this->transition($actor, $competition, 'results_published', function (Competition $competition): bool {
            if ($competition->storedStatus() === CompetitionStatus::ResultsPublished) {
                return false;
            }
            if ($competition->effectiveStatus() !== CompetitionStatus::Closed) {
                throw new DomainRuleViolation('COMPETITION_NOT_CLOSED', 'Results can be published only after the competition has closed.');
            }

            $competition->status = CompetitionStatus::ResultsPublished->value;
            $competition->closed_at ??= $competition->ends_at;
            $competition->results_published_at = now();

            return true;
        });
    }

    public function archive(UserProfile $actor, Competition $competition): Competition
    {
        return $this->transition($actor, $competition, 'archived', function (Competition $competition): bool {
            if ($competition->storedStatus() === CompetitionStatus::Archived) {
                return false;
            }
            $effective = $competition->effectiveStatus();
            if (! in_array($effective, [CompetitionStatus::Draft, CompetitionStatus::Closed, CompetitionStatus::ResultsPublished], true)) {
                throw new DomainRuleViolation('INVALID_STATUS_TRANSITION', 'Close the competition before archiving it.');
            }

            $competition->status = CompetitionStatus::Archived->value;

            return true;
        });
    }

    /**
     * @param  Closure(Competition): bool  $apply  Mutates the locked competition; returns false when nothing changed.
     */
    private function transition(UserProfile $actor, Competition $competition, string $event, Closure $apply): Competition
    {
        return DB::transaction(function () use ($actor, $competition, $event, $apply): Competition {
            $competition = Competition::query()->lockForUpdate()->findOrFail($competition->getKey());

            if ($apply($competition)) {
                $competition->save();
                $this->audit->record($actor, "competition.{$event}", 'competition', $competition->getKey(), $competition->mosque_id);
            }

            return $competition;
        });
    }

    /**
     * @param  list<CompetitionStatus>  $allowed
     */
    private function expect(Competition $competition, array $allowed): void
    {
        CompetitionGuards::assertNotArchived($competition);

        if (! in_array($competition->storedStatus(), $allowed, true)) {
            throw new DomainRuleViolation(
                'INVALID_STATUS_TRANSITION',
                "This action is not allowed while the competition is {$competition->status}.",
            );
        }
    }
}
