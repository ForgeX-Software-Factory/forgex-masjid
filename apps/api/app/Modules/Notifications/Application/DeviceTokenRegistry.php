<?php

namespace App\Modules\Notifications\Application;

use App\Models\DeviceToken;
use App\Models\UserProfile;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Registers push tokens of signed-in devices. A token identifies one app
 * install, so registering a known token moves it to the caller (the device
 * changed account) and reactivates it. Each person keeps at most
 * MAX_ACTIVE_PER_USER active tokens; the least recently seen are revoked.
 */
class DeviceTokenRegistry
{
    public const MAX_ACTIVE_PER_USER = 10;

    /** @return array{0: DeviceToken, 1: bool} The token and whether it was created. */
    public function register(UserProfile $user, string $token, string $platform): array
    {
        try {
            return $this->upsert($user, $token, $platform);
        } catch (UniqueConstraintViolationException) {
            // Another request registered the same token concurrently: update it instead.
            return $this->upsert($user, $token, $platform);
        }
    }

    /** Revokes one of the caller's tokens. Returns false when the caller does not own it. */
    public function unregister(UserProfile $user, string $tokenId): bool
    {
        $token = DeviceToken::query()->whereKey($tokenId)->where('user_profile_id', $user->getKey())->first();
        if ($token === null) {
            return false;
        }

        if ($token->revoked_at === null) {
            $token->revoked_at = now();
            $token->save();
        }

        return true;
    }

    /** @return array{0: DeviceToken, 1: bool} */
    private function upsert(UserProfile $user, string $token, string $platform): array
    {
        return DB::transaction(function () use ($user, $token, $platform): array {
            $existing = DeviceToken::query()->where('token', $token)->lockForUpdate()->first();
            $model = $existing ?? new DeviceToken;

            $model->token = $token;
            $model->user_profile_id = $user->getKey();
            $model->platform = $platform;
            $model->last_seen_at = now();
            $model->revoked_at = null;
            $model->save();

            $this->revokeOverflow($user);

            return [$model, $existing === null];
        });
    }

    private function revokeOverflow(UserProfile $user): void
    {
        $overflow = DeviceToken::query()->active()
            ->where('user_profile_id', $user->getKey())
            ->orderByDesc('last_seen_at')->orderByDesc('id')
            ->skip(self::MAX_ACTIVE_PER_USER)->take(PHP_INT_MAX)
            ->pluck('id');

        if ($overflow->isNotEmpty()) {
            DeviceToken::query()->whereKey($overflow->all())->update(['revoked_at' => now()]);
        }
    }
}
