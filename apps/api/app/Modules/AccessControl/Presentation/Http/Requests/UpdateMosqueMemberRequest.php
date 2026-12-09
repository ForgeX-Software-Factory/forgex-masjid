<?php

namespace App\Modules\AccessControl\Presentation\Http\Requests;

use App\Models\Mosque;
use App\Modules\AccessControl\Domain\MembershipStatus;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateMosqueMemberRequest extends FormRequest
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
            'status' => ['sometimes', Rule::in([MembershipStatus::Active->value, MembershipStatus::Revoked->value])],
            'role_code' => ['sometimes', 'string', Rule::exists('roles', 'code')->where('scope', 'mosque')],
        ];
    }
}
