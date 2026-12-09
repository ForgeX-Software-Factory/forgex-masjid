<?php

namespace App\Modules\Identity\Application;

use App\Models\UserProfile;
use Illuminate\Database\QueryException;
use stdClass;

class ProvisionUserProfile
{
    public function provision(stdClass $claims): UserProfile
    {
        $authUserId = $claims->sub;

        try {
            return UserProfile::query()->firstOrCreate(
                ['auth_user_id' => $authUserId],
                [
                    'display_name' => $this->initialDisplayName($claims),
                    'preferred_locale' => 'ar',
                ],
            );
        } catch (QueryException $exception) {
            $profile = UserProfile::query()->where('auth_user_id', $authUserId)->first();

            if ($profile !== null) {
                return $profile;
            }

            throw $exception;
        }
    }

    private function initialDisplayName(stdClass $claims): string
    {
        $metadata = $claims->user_metadata ?? null;
        $name = $metadata instanceof stdClass
            ? ($metadata->full_name ?? $metadata->name ?? null)
            : null;

        if (! is_string($name) || trim($name) === '') {
            return 'New user';
        }

        return mb_substr(trim($name), 0, 120);
    }
}
