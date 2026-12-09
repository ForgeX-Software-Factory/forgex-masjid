<?php

namespace App\Modules\Competitions\Presentation\Http\Requests;

use App\Models\Competition;
use App\Models\Mosque;
use App\Models\RamadanSeason;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

/** Create (mosque route) or update (competition route) a competition. */
class CompetitionRequest extends FormRequest
{
    public const MAX_ATTEMPTS = 10;

    public function authorize(): Response
    {
        return Gate::forUser($this->user())->inspect('manageCompetitions', $this->mosque());
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $presence = $this->competition() !== null ? ['sometimes', 'required'] : ['required'];

        return [
            'title' => [...$presence, 'string', 'max:200'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'season_id' => ['sometimes', 'nullable', 'uuid'],
            'starts_at' => [...$presence, 'date'],
            'ends_at' => [...$presence, 'date'],
            'results_reveal_at' => ['sometimes', 'nullable', 'date'],
            'max_attempts' => ['sometimes', 'integer', 'between:1,'.self::MAX_ATTEMPTS],
            'shuffle_questions' => ['sometimes', 'boolean'],
            'shuffle_options' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $seasonId = $this->input('season_id');
            if ($seasonId !== null && ! RamadanSeason::query()->whereKey($seasonId)->where('mosque_id', $this->mosque()->getKey())->exists()) {
                $validator->errors()->add('season_id', 'The season does not belong to this mosque.');
            }

            $existing = $this->competition();
            $starts = $this->time('starts_at') ?? $existing?->starts_at;
            $ends = $this->time('ends_at') ?? $existing?->ends_at;
            $reveal = $this->has('results_reveal_at') ? $this->time('results_reveal_at') : $existing?->results_reveal_at;

            if ($starts !== null && $ends !== null && $ends <= $starts) {
                $validator->errors()->add('ends_at', 'The end time must be after the start time.');
            }
            if ($reveal !== null && $ends !== null && $reveal < $ends) {
                $validator->errors()->add('results_reveal_at', 'Results cannot be revealed before the competition ends.');
            }
        }];
    }

    /**
     * Validated attributes with times normalized to UTC.
     *
     * @return array<string, mixed>
     */
    public function competitionData(): array
    {
        $data = $this->validated();
        foreach (['starts_at', 'ends_at', 'results_reveal_at'] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = $this->time($field);
            }
        }

        return $data;
    }

    public function competition(): ?Competition
    {
        $competition = $this->route('competition');

        return $competition instanceof Competition ? $competition : null;
    }

    private function mosque(): Mosque
    {
        /** @var Mosque $mosque */
        $mosque = $this->competition()?->mosque ?? $this->route('mosque');

        return $mosque;
    }

    private function time(string $field): ?CarbonImmutable
    {
        $value = $this->input($field);

        return $value === null ? null : CarbonImmutable::parse($value)->utc();
    }
}
