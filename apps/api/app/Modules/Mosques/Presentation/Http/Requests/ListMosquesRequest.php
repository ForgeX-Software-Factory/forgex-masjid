<?php

namespace App\Modules\Mosques\Presentation\Http\Requests;

use App\Modules\Mosques\Domain\MosqueStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListMosquesRequest extends FormRequest
{
    public const DEFAULT_PER_PAGE = 20;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'city' => ['sometimes', 'nullable', 'string', 'max:120'],
            'status' => ['sometimes', 'nullable', Rule::in(MosqueStatus::values())],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ];
    }

    public function search(): ?string
    {
        return $this->filled('search') ? (string) $this->validated('search') : null;
    }

    public function city(): ?string
    {
        return $this->filled('city') ? (string) $this->validated('city') : null;
    }

    public function status(): ?string
    {
        return $this->filled('status') ? (string) $this->validated('status') : null;
    }

    public function perPage(): int
    {
        return (int) ($this->validated('per_page') ?? self::DEFAULT_PER_PAGE);
    }
}
