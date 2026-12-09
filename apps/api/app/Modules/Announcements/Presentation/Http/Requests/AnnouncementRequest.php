<?php

namespace App\Modules\Announcements\Presentation\Http\Requests;

use App\Models\Announcement;
use App\Models\Mosque;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

/** Create (mosque route) or update (announcement route) an announcement. */
class AnnouncementRequest extends FormRequest
{
    public const BODY_MAX = 5000;

    public function authorize(): Response
    {
        return Gate::forUser($this->user())->inspect('publishAnnouncements', $this->mosque());
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $presence = $this->announcement() !== null ? ['sometimes', 'required'] : ['required'];

        return [
            'title' => [...$presence, 'string', 'max:200'],
            'body' => [...$presence, 'string', 'max:'.self::BODY_MAX],
            'publish_at' => ['sometimes', 'nullable', 'date'],
            'expires_at' => ['sometimes', 'nullable', 'date'],
            'notify_followers' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $existing = $this->announcement();
            $publish = $this->has('publish_at') ? $this->time('publish_at') : $existing?->publish_at;
            $expires = $this->has('expires_at') ? $this->time('expires_at') : $existing?->expires_at;

            if ($expires !== null && $publish !== null && $expires <= $publish) {
                $validator->errors()->add('expires_at', 'The expiry time must be after the publish time.');
            }
            if ($this->has('expires_at') && $expires !== null && $expires <= now()) {
                $validator->errors()->add('expires_at', 'The expiry time must be in the future.');
            }
        }];
    }

    /**
     * Validated attributes with times normalized to UTC.
     *
     * @return array<string, mixed>
     */
    public function announcementData(): array
    {
        $data = $this->validated();
        foreach (['publish_at', 'expires_at'] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = $this->time($field);
            }
        }

        return $data;
    }

    public function announcement(): ?Announcement
    {
        $announcement = $this->route('announcement');

        return $announcement instanceof Announcement ? $announcement : null;
    }

    private function mosque(): Mosque
    {
        /** @var Mosque $mosque */
        $mosque = $this->announcement()?->mosque ?? $this->route('mosque');

        return $mosque;
    }

    private function time(string $field): ?CarbonImmutable
    {
        $value = $this->input($field);

        return $value === null ? null : CarbonImmutable::parse($value)->utc()->startOfSecond();
    }
}
