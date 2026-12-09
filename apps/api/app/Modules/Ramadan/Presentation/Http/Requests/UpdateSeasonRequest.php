<?php

namespace App\Modules\Ramadan\Presentation\Http\Requests;

use App\Models\RamadanSeason;
use App\Modules\Ramadan\Domain\SeasonStatus;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateSeasonRequest extends FormRequest
{
    public function authorize(): Response
    {
        $season = $this->season();
        $gate = Gate::forUser($this->user());
        $decision = $gate->inspect('manageKhatmah', $season->mosque);

        // Approving an overlapping published season is a platform decision.
        if ($decision->allowed() && $this->boolean('allow_overlap')) {
            return $gate->inspect('changeStatus', $season->mosque);
        }

        return $decision;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            ...SeasonRules::attributes(partial: true),
            'status' => ['sometimes', Rule::in(SeasonStatus::values())],
            'allow_overlap' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        $season = $this->season();

        return [fn (Validator $validator) => SeasonRules::checkRange(
            $validator,
            $this->input('start_date', $season->start_date->format('Y-m-d')),
            $this->input('end_date', $season->end_date->format('Y-m-d')),
        )];
    }

    /** @return array<string, mixed> */
    public function seasonChanges(): array
    {
        $changes = $this->validated();
        unset($changes['allow_overlap']);

        return $changes;
    }

    public function season(): RamadanSeason
    {
        /** @var RamadanSeason $season */
        $season = $this->route('season');

        return $season;
    }
}
