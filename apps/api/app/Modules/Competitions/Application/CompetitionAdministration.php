<?php

namespace App\Modules\Competitions\Application;

use App\Models\Competition;
use App\Models\Mosque;
use App\Models\UserProfile;
use App\Modules\Audit\Application\AuditLogger;
use App\Modules\Competitions\Domain\CompetitionStatus;
use App\Modules\SharedKernel\Domain\DomainRuleViolation;
use Illuminate\Support\Facades\DB;

/** Create and edit competitions. Rules and timing are editable only while draft. */
class CompetitionAdministration
{
    /** Fields that may still change after publication. */
    public const ALWAYS_EDITABLE = ['title', 'description', 'results_reveal_at'];

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $attributes  Validated attributes.
     */
    public function create(UserProfile $actor, Mosque $mosque, array $attributes): Competition
    {
        return DB::transaction(function () use ($actor, $mosque, $attributes): Competition {
            $competition = new Competition($attributes);
            $competition->mosque_id = $mosque->getKey();
            $competition->status = CompetitionStatus::Draft->value;
            $competition->created_by = $actor->getKey();
            $competition->save();

            $this->audit->record($actor, 'competition.created', 'competition', $competition->getKey(), $mosque->getKey(), [
                'title' => $competition->title,
            ]);

            return $competition->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $changes  Validated attributes.
     */
    public function update(UserProfile $actor, Competition $competition, array $changes): Competition
    {
        return DB::transaction(function () use ($actor, $competition, $changes): Competition {
            $competition = Competition::query()->lockForUpdate()->findOrFail($competition->getKey());
            CompetitionGuards::assertNotArchived($competition);

            $locked = array_diff(array_keys($changes), self::ALWAYS_EDITABLE);
            if ($locked !== [] && $competition->storedStatus() !== CompetitionStatus::Draft) {
                throw new DomainRuleViolation(
                    'COMPETITION_LOCKED',
                    'Timing and rules can only be changed while the competition is a draft.',
                );
            }

            $competition->fill($changes)->save();

            $this->audit->record($actor, 'competition.updated', 'competition', $competition->getKey(), $competition->mosque_id, [
                'fields' => array_keys($changes),
            ]);

            return $competition->refresh();
        });
    }
}
