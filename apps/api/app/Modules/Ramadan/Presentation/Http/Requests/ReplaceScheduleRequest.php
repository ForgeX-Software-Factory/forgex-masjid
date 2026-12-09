<?php

namespace App\Modules\Ramadan\Presentation\Http\Requests;

use App\Models\KhatmahPlan;
use App\Modules\Ramadan\Domain\PrayerSlot;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Replaces a plan's whole schedule. The schedule is deliberately free-form:
 * any number of rows per day, optional prayer slot, a juz range and/or a short
 * reading reference. Nothing assumes a fixed number of juz or prayers per day.
 *
 * reading_reference holds references such as "Al-Baqarah 1–50", never ayah
 * text (docs/09): it is capped at 200 characters.
 */
class ReplaceScheduleRequest extends FormRequest
{
    public const MAX_ITEMS = 1000;

    public function authorize(): Response
    {
        return Gate::forUser($this->user())->inspect('manageKhatmah', $this->plan()->season->mosque);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'items' => ['present', 'array', 'max:'.self::MAX_ITEMS],
            'items.*' => ['array'],
            'items.*.day_number' => ['required', 'integer', 'min:1', 'max:'.SeasonRules::MAX_DAYS],
            'items.*.prayer_slot' => ['nullable', Rule::in(PrayerSlot::values())],
            'items.*.display_order' => ['nullable', 'integer', 'min:0', 'max:32767'],
            'items.*.juz_start' => ['nullable', 'integer', 'between:1,30', 'required_with:items.*.juz_end'],
            'items.*.juz_end' => ['nullable', 'integer', 'between:1,30', 'required_with:items.*.juz_start'],
            'items.*.reading_reference' => ['nullable', 'string', 'max:200'],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $items = $this->input('items');
            if (! is_array($items) || $validator->errors()->has('items')) {
                return;
            }

            $calendar = $this->plan()->season->calendar();
            $positions = [];

            foreach (array_values($items) as $index => $item) {
                if (! is_array($item) || $validator->errors()->has("items.{$index}.*")) {
                    continue;
                }

                $day = filter_var($item['day_number'] ?? null, FILTER_VALIDATE_INT);
                if ($day !== false && ! $calendar->contains($day)) {
                    $validator->errors()->add(
                        "items.{$index}.day_number",
                        "Day {$day} is outside this season ({$calendar->dayCount()} days).",
                    );
                }

                $start = $item['juz_start'] ?? null;
                $end = $item['juz_end'] ?? null;
                if (is_numeric($start) && is_numeric($end) && (int) $end < (int) $start) {
                    $validator->errors()->add("items.{$index}.juz_end", 'The last juz must not be before the first juz.');
                }

                $reference = trim((string) ($item['reading_reference'] ?? ''));
                if ($start === null && $reference === '') {
                    $validator->errors()->add(
                        "items.{$index}.reading_reference",
                        'Each row needs a juz range or a reading reference.',
                    );
                }

                $order = $item['display_order'] ?? null;
                if ($day !== false && is_numeric($order)) {
                    $key = $day.':'.(int) $order;
                    if (isset($positions[$key])) {
                        $validator->errors()->add("items.{$index}.display_order", 'Two rows on the same day share this order.');
                    }
                    $positions[$key] = true;
                }
            }
        }];
    }

    /** @return list<array<string, mixed>> */
    public function items(): array
    {
        return array_values($this->validated('items'));
    }

    public function plan(): KhatmahPlan
    {
        /** @var KhatmahPlan $plan */
        $plan = $this->route('plan');

        return $plan;
    }
}
