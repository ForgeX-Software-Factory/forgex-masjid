<?php

namespace App\Modules\Ramadan\Application;

use App\Models\Mosque;
use App\Models\RamadanSeason;
use App\Models\UserProfile;
use App\Modules\Audit\Application\AuditLogger;
use App\Modules\Ramadan\Domain\SeasonStatus;
use Illuminate\Support\Facades\DB;

class CreateSeason
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $attributes  Validated season attributes.
     */
    public function handle(UserProfile $actor, Mosque $mosque, array $attributes): RamadanSeason
    {
        return DB::transaction(function () use ($actor, $mosque, $attributes): RamadanSeason {
            $season = new RamadanSeason($attributes);
            $season->mosque_id = $mosque->getKey();
            $season->timezone = $attributes['timezone'] ?? $mosque->timezone;
            $season->status = SeasonStatus::Draft->value;
            $season->created_by = $actor->getKey();
            $season->save();

            $this->audit->record($actor, 'ramadan_season.created', 'ramadan_season', $season->getKey(), $mosque->getKey(), [
                'label' => $season->label,
            ]);

            return $season->refresh();
        });
    }
}
