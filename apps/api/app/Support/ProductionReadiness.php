<?php

namespace App\Support;

/**
 * Checks the runtime configuration of a deployed environment (staging or
 * production). Reports problems only; values are never printed because some
 * of them are secrets.
 */
class ProductionReadiness
{
    /**
     * @return list<string> Problems found; empty when the configuration is acceptable.
     */
    public function problems(): array
    {
        $problems = [];
        $https = static fn (mixed $url): bool => is_string($url) && str_starts_with($url, 'https://');

        if (config('app.debug')) {
            $problems[] = 'APP_DEBUG must be false.';
        }
        if (in_array(config('app.env'), ['local', 'testing'], true)) {
            $problems[] = 'APP_ENV must be staging or production.';
        }
        if (! is_string(config('app.key')) || config('app.key') === '') {
            $problems[] = 'APP_KEY must be set.';
        }
        if (! $https(config('app.url'))) {
            $problems[] = 'APP_URL must use HTTPS.';
        }

        $connection = (string) config('database.default');
        if ($connection !== 'pgsql') {
            $problems[] = 'DB_CONNECTION must be pgsql.';
        } elseif (! in_array(config('database.connections.pgsql.sslmode'), ['require', 'verify-ca', 'verify-full'], true)) {
            $problems[] = 'DB_SSLMODE must be require, verify-ca or verify-full.';
        }
        if (config('database.connections.pgsql.username') === 'postgres') {
            $problems[] = 'Use a restricted database role rather than postgres where practical.';
        }

        foreach (['url', 'jwks_url'] as $key) {
            $value = config("services.supabase.{$key}");
            if ($value !== null && $value !== '' && ! $https($value)) {
                $problems[] = 'Supabase URLs must use HTTPS.';
                break;
            }
        }
        if (config('services.supabase.url') === '' || config('services.supabase.allowed_algorithms') === []) {
            $problems[] = 'SUPABASE_URL and SUPABASE_JWT_ALLOWED_ALGORITHMS must be set.';
        }

        $origins = (array) config('cors.allowed_origins');
        if ($origins === []) {
            $problems[] = 'CORS_ALLOWED_ORIGINS must list the admin dashboard origin.';
        }
        foreach ($origins as $origin) {
            if ($origin === '*' || ! $https($origin)) {
                $problems[] = 'CORS_ALLOWED_ORIGINS must contain explicit HTTPS origins only.';
                break;
            }
        }

        if (config('queue.default') === 'sync') {
            $problems[] = 'QUEUE_CONNECTION must not be sync: notifications need a worker.';
        }

        $fcmPath = (string) config('services.fcm.credentials_path');
        if ($fcmPath !== '' && ! is_readable($fcmPath)) {
            $problems[] = 'FCM_CREDENTIALS_PATH is set but the file is not readable.';
        }

        return $problems;
    }
}
