<?php

namespace App\Modules\Ramadan\Presentation\Http\Requests;

use App\Models\KhatmahPlan;
use App\Models\RamadanSeason;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Create (season route) or update (plan route) a plan's name and description. */
class KhatmahPlanRequest extends FormRequest
{
    public function authorize(): Response
    {
        $plan = $this->route('plan');
        $season = $plan instanceof KhatmahPlan ? $plan->season : $this->route('season');

        /** @var RamadanSeason $season */
        return Gate::forUser($this->user())->inspect('manageKhatmah', $season->mosque);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $presence = $this->route('plan') instanceof KhatmahPlan ? ['sometimes', 'required'] : ['required'];

        return [
            'name' => [...$presence, 'string', 'max:160'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }
}
