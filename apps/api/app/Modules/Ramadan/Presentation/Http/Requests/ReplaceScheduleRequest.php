<?php

namespace App\Modules\Ramadan\Presentation\Http\Requests;

use App\Models\KhatmahPlan;
use App\Modules\Quran\Domain\DivisionUnit;
use App\Modules\Quran\Domain\QuranStructure;
use App\Modules\Ramadan\Domain\PrayerSlot;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Replaces a plan's whole schedule. The schedule is deliberately free-form:
 * any number of rows per day, optional prayer slot, an exact ayah range
 * (surah:ayah to surah:ayah, ADR-013), a juz range and/or a short reading
 * reference. Nothing assumes a fixed number of juz or prayers per day. When a
 * row has an ayah range its juz range is derived from it.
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
            'items.*.ayah_start' => ['nullable', 'array:surah,ayah', 'required_with:items.*.ayah_end'],
            'items.*.ayah_end' => ['nullable', 'array:surah,ayah', 'required_with:items.*.ayah_start'],
            'items.*.ayah_start.surah' => ['required_with:items.*.ayah_start', 'integer', 'between:1,114'],
            'items.*.ayah_start.ayah' => ['required_with:items.*.ayah_start', 'integer', 'min:1'],
            'items.*.ayah_end.surah' => ['required_with:items.*.ayah_end', 'integer', 'between:1,114'],
            'items.*.ayah_end.ayah' => ['required_with:items.*.ayah_end', 'integer', 'min:1'],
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

                $hasAyahRange = $this->validateAyahRange($validator, $index, $item);

                $reference = trim((string) ($item['reading_reference'] ?? ''));
                if (! $hasAyahRange && $start === null && $reference === '') {
                    $validator->errors()->add(
                        "items.{$index}.reading_reference",
                        'Each row needs an ayah range, a juz range or a reading reference.',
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

    /**
     * Validated rows, with ayah ranges stored as global positions and the juz
     * range derived from them.
     *
     * @return list<array<string, mixed>>
     */
    public function items(): array
    {
        $quran = app(QuranStructure::class);

        return array_map(static function (array $item) use ($quran): array {
            $start = $item['ayah_start'] ?? null;
            $end = $item['ayah_end'] ?? null;
            unset($item['ayah_start'], $item['ayah_end']);
            if ($start === null || $end === null) {
                return $item + ['ayah_start' => null, 'ayah_end' => null];
            }

            $first = $quran->globalPosition((int) $start['surah'], (int) $start['ayah']);
            $last = $quran->globalPosition((int) $end['surah'], (int) $end['ayah']);

            return array_merge($item, [
                'ayah_start' => $first,
                'ayah_end' => $last,
                'juz_start' => $quran->divisionOf(DivisionUnit::Juz, $first),
                'juz_end' => $quran->divisionOf(DivisionUnit::Juz, $last),
            ]);
        }, array_values($this->validated('items')));
    }

    /**
     * Checks that both ends name real ayahs and that the range runs forward.
     *
     * @param  array<string, mixed>  $item
     */
    private function validateAyahRange(Validator $validator, int $index, array $item): bool
    {
        $start = $item['ayah_start'] ?? null;
        $end = $item['ayah_end'] ?? null;
        if (! is_array($start) || ! is_array($end) || $validator->errors()->has("items.{$index}.ayah_start*") || $validator->errors()->has("items.{$index}.ayah_end*")) {
            return $start !== null;
        }

        $quran = app(QuranStructure::class);
        $valid = true;
        foreach (['ayah_start' => $start, 'ayah_end' => $end] as $field => $point) {
            $surah = (int) $point['surah'];
            $ayah = (int) $point['ayah'];
            if (! $quran->isValid($surah, $ayah)) {
                $count = $quran->surahs()[$surah - 1]['ayahs'];
                $validator->errors()->add("items.{$index}.{$field}.ayah", "Surah {$surah} has {$count} ayahs.");
                $valid = false;
            }
        }

        if ($valid && $quran->globalPosition((int) $end['surah'], (int) $end['ayah']) < $quran->globalPosition((int) $start['surah'], (int) $start['ayah'])) {
            $validator->errors()->add("items.{$index}.ayah_end", 'The range must end at or after its first ayah.');
        }

        return true;
    }

    public function plan(): KhatmahPlan
    {
        /** @var KhatmahPlan $plan */
        $plan = $this->route('plan');

        return $plan;
    }
}
