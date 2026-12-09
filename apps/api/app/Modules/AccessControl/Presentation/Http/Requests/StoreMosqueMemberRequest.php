<?php

namespace App\Modules\AccessControl\Presentation\Http\Requests;

use App\Models\Mosque;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreMosqueMemberRequest extends FormRequest
{
    public function authorize(): Response
    {
        /** @var Mosque $mosque */
        $mosque = $this->route('mosque');

        return Gate::forUser($this->user())->inspect('manageMembers', $mosque);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'user_profile_id' => ['required', 'uuid', Rule::exists('user_profiles', 'id')],
            'role_code' => ['required', 'string', Rule::exists('roles', 'code')->where('scope', 'mosque')],
        ];
    }
}
