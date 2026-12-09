<?php

namespace App\Modules\Ramadan\Presentation\Http\Requests;

use DateTimeImmutable;
use Illuminate\Validation\Validator;

final class SeasonRules
{
    /** A season longer than this is almost certainly a data-entry mistake. */
    public const MAX_DAYS = 60;

    /**
     * @return array<string, list<mixed>>
     */
    public static function attributes(bool $partial): array
    {
        $presence = $partial ? ['sometimes', 'required'] : ['required'];

        return [
            'label' => [...$presence, 'string', 'max:120'],
            'hijri_year' => ['sometimes', 'nullable', 'integer', 'between:1400,1600'],
            'start_date' => [...$presence, 'date_format:Y-m-d'],
            'end_date' => [...$presence, 'date_format:Y-m-d'],
            'timezone' => ['sometimes', 'required', 'string', 'max:64', 'timezone:all'],
        ];
    }

    /** Validates the effective date range, merging submitted values over existing ones. */
    public static function checkRange(Validator $validator, ?string $start, ?string $end): void
    {
        if ($validator->errors()->hasAny(['start_date', 'end_date']) || $start === null || $end === null) {
            return;
        }

        $startDate = DateTimeImmutable::createFromFormat('!Y-m-d', $start);
        $endDate = DateTimeImmutable::createFromFormat('!Y-m-d', $end);

        if ($startDate === false || $endDate === false) {
            return;
        }

        if ($endDate < $startDate) {
            $validator->errors()->add('end_date', 'The end date must be on or after the start date.');
        } elseif ($startDate->diff($endDate)->days + 1 > self::MAX_DAYS) {
            $validator->errors()->add('end_date', 'A season can be at most '.self::MAX_DAYS.' days long.');
        }
    }
}
