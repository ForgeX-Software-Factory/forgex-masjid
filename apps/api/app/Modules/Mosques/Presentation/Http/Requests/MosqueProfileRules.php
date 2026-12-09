<?php

namespace App\Modules\Mosques\Presentation\Http\Requests;

/**
 * Validation rules for editable mosque profile fields, shared by create and update.
 */
final class MosqueProfileRules
{
    /**
     * @return array<string, list<mixed>>
     */
    public static function profile(bool $partial): array
    {
        $presence = $partial ? ['sometimes', 'required'] : ['required'];

        return [
            'name' => [...$presence, 'string', 'max:200'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'address_text' => ['sometimes', 'nullable', 'string', 'max:500'],
            'city' => ['sometimes', 'nullable', 'string', 'max:120'],
            'country_code' => ['sometimes', 'required', 'string', 'regex:/^[A-Z]{2}$/'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'timezone' => ['sometimes', 'required', 'string', 'max:64', 'timezone:all'],
            'public_phone' => ['sometimes', 'nullable', 'string', 'max:20', 'regex:/^\+?[0-9][0-9 \-]{5,18}$/'],
        ];
    }
}
