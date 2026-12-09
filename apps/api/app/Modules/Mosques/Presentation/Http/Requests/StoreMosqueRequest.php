<?php

namespace App\Modules\Mosques\Presentation\Http\Requests;

use App\Models\Mosque;
use App\Modules\Mosques\Domain\MosqueStatus;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreMosqueRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::forUser($this->user())->inspect('create', Mosque::class);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            ...MosqueProfileRules::profile(partial: false),
            'slug' => ['sometimes', 'string', 'max:180', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('mosques', 'slug')],
            'status' => ['sometimes', Rule::in([MosqueStatus::Pending->value, MosqueStatus::Active->value])],
        ];
    }
}
