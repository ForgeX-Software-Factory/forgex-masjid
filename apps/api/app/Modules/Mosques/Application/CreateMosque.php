<?php

namespace App\Modules\Mosques\Application;

use App\Models\Mosque;
use App\Models\UserProfile;
use App\Modules\Audit\Application\AuditLogger;
use App\Modules\Mosques\Domain\MosqueStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateMosque
{
    private const MAX_SLUG_LENGTH = 180;

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $attributes  Validated profile attributes.
     */
    public function handle(UserProfile $actor, array $attributes): Mosque
    {
        return DB::transaction(function () use ($actor, $attributes): Mosque {
            $mosque = new Mosque($attributes);
            $mosque->slug = $attributes['slug'] ?? $this->generateSlug((string) $attributes['name']);
            $mosque->status = $attributes['status'] ?? MosqueStatus::Pending->value;
            $mosque->created_by = $actor->getKey();
            $mosque->save();

            $this->audit->record($actor, 'mosque.created', 'mosque', $mosque->getKey(), $mosque->getKey(), [
                'status' => $mosque->status,
            ]);

            return $mosque->refresh();
        });
    }

    private function generateSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name), self::MAX_SLUG_LENGTH - 7, '');
        $base = trim($base, '-') !== '' ? trim($base, '-') : 'mosque';
        $slug = $base;

        while (Mosque::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.Str::lower(Str::random(6));
        }

        return $slug;
    }
}
