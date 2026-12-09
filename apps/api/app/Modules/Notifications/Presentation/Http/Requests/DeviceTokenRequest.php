<?php

namespace App\Modules\Notifications\Presentation\Http\Requests;

use App\Modules\Notifications\Domain\DevicePlatform;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeviceTokenRequest extends FormRequest
{
    /** FCM registration tokens are well under this; the cap bounds storage. */
    public const TOKEN_MAX = 4096;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'min:20', 'max:'.self::TOKEN_MAX, 'regex:/^[A-Za-z0-9_:\-\.]+$/'],
            'platform' => ['required', 'string', Rule::in(DevicePlatform::values())],
        ];
    }
}
