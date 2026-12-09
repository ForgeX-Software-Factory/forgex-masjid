<?php

namespace App\Modules\Mosques\Presentation\Http\Resources;

use App\Models\Mosque;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Public mosque profile. Never includes staff, membership or audit data.
 *
 * @mixin Mosque
 */
class PublicMosqueResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'description' => $this->description,
            'address_text' => $this->address_text,
            'city' => $this->city,
            'country_code' => $this->country_code,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'timezone' => $this->timezone,
            'public_phone' => $this->public_phone,
            'share_url' => self::shareUrl($this->slug),
        ];
    }

    /** Public deep link encoded in the mosque QR code; contains only the slug. */
    public static function shareUrl(string $slug): ?string
    {
        $base = rtrim((string) config('services.mosque_links.base_url'), '/');

        return $base === '' ? null : $base.'/'.rawurlencode($slug);
    }
}
