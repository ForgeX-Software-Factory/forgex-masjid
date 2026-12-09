<?php

namespace App\Modules\Ramadan\Presentation\Http\Requests;

use App\Models\Mosque;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class StoreSeasonRequest extends FormRequest
{
    public function authorize(): Response
    {
        /** @var Mosque $mosque */
        $mosque = $this->route('mosque');

        return Gate::forUser($this->user())->inspect('manageKhatmah', $mosque);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return SeasonRules::attributes(partial: false);
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [fn (Validator $validator) => SeasonRules::checkRange(
            $validator,
            $this->input('start_date'),
            $this->input('end_date'),
        )];
    }
}
