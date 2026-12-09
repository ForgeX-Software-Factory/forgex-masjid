<?php

namespace Tests\Concerns;

use App\Models\KhatmahPlan;
use App\Models\KhatmahScheduleItem;
use App\Models\Mosque;
use App\Models\RamadanSeason;

trait InteractsWithRamadan
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function season(Mosque $mosque, string $status = 'draft', array $attributes = []): RamadanSeason
    {
        $season = new RamadanSeason([
            'label' => 'رمضان 1448',
            'hijri_year' => 1448,
            'start_date' => '2027-02-08',
            'end_date' => '2027-03-09',
            'timezone' => 'Asia/Riyadh',
            ...$attributes,
        ]);
        $season->mosque_id = $mosque->getKey();
        $season->status = $status;
        $season->save();

        return $season;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    protected function plan(RamadanSeason $season, string $status = 'draft', array $items = []): KhatmahPlan
    {
        $plan = new KhatmahPlan(['name' => 'ختمة التراويح']);
        $plan->season_id = $season->getKey();
        $plan->status = $status;
        $plan->published_at = $status === 'published' ? now() : null;
        $plan->save();

        $calendar = $season->calendar();
        foreach ($items as $order => $item) {
            $model = new KhatmahScheduleItem(['display_order' => $order, ...$item]);
            $model->plan_id = $plan->getKey();
            $model->schedule_date = $calendar->dateFor($item['day_number']);
            $model->save();
        }

        return $plan;
    }
}
