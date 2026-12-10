<?php

namespace App\Modules\Ramadan\Presentation\Http\Requests;

use App\Models\KhatmahPlan;
use App\Modules\Quran\Domain\DivisionUnit;
use App\Modules\Ramadan\Domain\PrayerSlot;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Options for proposing a balanced ayah-range schedule: how many days, which
 * sessions each day and whether boundaries snap to pages or quarter-hizbs.
 */
class AyahDistributionRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::forUser($this->user())->inspect('manageKhatmah', $this->plan()->season->mosque);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'first_day' => ['sometimes', 'integer', 'min:1', 'max:'.SeasonRules::MAX_DAYS],
            'days' => ['required', 'integer', 'min:1', 'max:'.SeasonRules::MAX_DAYS],
            'sessions' => ['required', 'array', 'min:1', 'max:6'],
            'sessions.*' => ['distinct', Rule::in(PrayerSlot::values())],
            'unit' => ['sometimes', Rule::in([DivisionUnit::Page->value, DivisionUnit::HizbQuarter->value])],
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $lastDay = $this->firstDay() + (int) $this->input('days') - 1;
            $dayCount = $this->plan()->season->calendar()->dayCount();
            if ($lastDay > $dayCount) {
                $validator->errors()->add('days', "The schedule would end on day {$lastDay}, after the season's {$dayCount} days.");
            }
        }];
    }

    public function firstDay(): int
    {
        return (int) $this->input('first_day', 1);
    }

    public function unit(): DivisionUnit
    {
        return DivisionUnit::from((string) $this->input('unit', DivisionUnit::Page->value));
    }

    public function plan(): KhatmahPlan
    {
        /** @var KhatmahPlan $plan */
        $plan = $this->route('plan');

        return $plan;
    }
}
