<?php

namespace App\Modules\Ramadan\Application;

use App\Models\KhatmahPlan;
use App\Models\Mosque;
use App\Models\RamadanSeason;
use App\Modules\Ramadan\Domain\PlanStatus;
use App\Modules\Ramadan\Domain\SeasonStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** Read side for worshippers: only published (and archived, historical) content. */
class PublicKhatmahQueries
{
    /** @return Collection<int, RamadanSeason> */
    public function seasons(Mosque $mosque): Collection
    {
        return $mosque->ramadanSeasons()
            ->whereIn('status', [SeasonStatus::Published->value, SeasonStatus::Archived->value])
            ->orderByDesc('start_date')
            ->get();
    }

    /** @return array{season: RamadanSeason, plan: KhatmahPlan} */
    public function publishedKhatmah(Mosque $mosque, string $seasonId): array
    {
        $season = $mosque->ramadanSeasons()
            ->whereKey($seasonId)
            ->whereIn('status', [SeasonStatus::Published->value, SeasonStatus::Archived->value])
            ->firstOrFail();

        $plan = $season->plans()
            ->where('status', PlanStatus::Published->value)
            ->with('items')
            ->first();

        if ($plan === null) {
            throw (new ModelNotFoundException)->setModel(KhatmahPlan::class);
        }

        return ['season' => $season, 'plan' => $plan];
    }
}
