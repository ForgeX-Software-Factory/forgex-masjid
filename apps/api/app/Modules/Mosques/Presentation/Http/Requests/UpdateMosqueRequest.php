<?php

namespace App\Modules\Mosques\Presentation\Http\Requests;

use App\Models\Mosque;
use App\Modules\Mosques\Domain\MosqueStatus;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateMosqueRequest extends FormRequest
{
    public function authorize(): Response
    {
        /** @var Mosque $mosque */
        $mosque = $this->route('mosque');
        $gate = Gate::forUser($this->user());

        if ($this->has('status')) {
            $statusDecision = $gate->inspect('changeStatus', $mosque);

            if ($statusDecision->denied()) {
                return $statusDecision;
            }
        }

        return $gate->inspect('update', $mosque);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            ...MosqueProfileRules::profile(partial: true),
            // The slug backs QR codes and deep links, so it is stable once issued.
            'slug' => ['prohibited'],
            'status' => ['sometimes', Rule::in(MosqueStatus::values())],
        ];
    }
}
