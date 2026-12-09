<?php

namespace App\Modules\Notifications\Infrastructure;

use App\Modules\Notifications\Application\PushGateway;
use App\Modules\Notifications\Domain\PushMessage;
use App\Modules\Notifications\Domain\PushResult;
use Firebase\JWT\JWT;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Firebase Cloud Messaging HTTP v1. Authenticates with a service account
 * (OAuth 2.0 JWT bearer grant) whose JSON key file lives outside the
 * repository; the key and access tokens are never logged.
 */
class FcmPushGateway implements PushGateway
{
    public const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    public const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    private const CACHE_KEY = 'notifications.fcm.access_token';

    /** FCM error codes meaning the token will never work again. */
    private const INVALID_TOKEN_CODES = ['UNREGISTERED', 'INVALID_ARGUMENT', 'SENDER_ID_MISMATCH'];

    /** FCM error codes worth retrying later. */
    private const TRANSIENT_CODES = ['QUOTA_EXCEEDED', 'UNAVAILABLE', 'INTERNAL'];

    public function __construct(
        private readonly string $projectId,
        private readonly string $credentialsPath,
        private readonly int $timeoutSeconds = 10,
    ) {}

    public function isConfigured(): bool
    {
        return $this->projectId !== '' && $this->credentialsPath !== '';
    }

    public function send(string $token, PushMessage $message): PushResult
    {
        try {
            $accessToken = $this->accessToken();
        } catch (ConnectionException) {
            return PushResult::transient('fcm_auth_unreachable');
        } catch (RuntimeException $exception) {
            return $exception->getCode() >= 500
                ? PushResult::transient('fcm_auth_unavailable')
                : PushResult::rejected('fcm_auth_failed');
        }

        try {
            $response = Http::withToken($accessToken)
                ->timeout($this->timeoutSeconds)
                ->acceptJson()
                ->post($this->sendUrl(), ['message' => $this->payload($token, $message)]);
        } catch (ConnectionException) {
            return PushResult::transient('fcm_unreachable');
        }

        return $this->result($response);
    }

    private function result(Response $response): PushResult
    {
        if ($response->successful()) {
            return PushResult::sent((string) $response->json('name', ''));
        }

        $status = $response->status();
        $code = $this->errorCode($response);

        if ($status === 401) {
            // The cached access token was rejected; fetch a new one on retry.
            Cache::forget(self::CACHE_KEY);

            return PushResult::transient('fcm_unauthorized');
        }
        if ($status === 404 || in_array($code, self::INVALID_TOKEN_CODES, true)) {
            return PushResult::invalidToken(strtolower($code ?? 'unregistered'));
        }
        if ($status === 429 || $status >= 500 || in_array($code, self::TRANSIENT_CODES, true)) {
            return PushResult::transient(strtolower($code ?? "fcm_{$status}"));
        }

        return PushResult::rejected(strtolower($code ?? "fcm_{$status}"));
    }

    /** The FCM-specific error code from `error.details[].errorCode`, else the generic status. */
    private function errorCode(Response $response): ?string
    {
        foreach ((array) $response->json('error.details', []) as $detail) {
            if (is_array($detail) && is_string($detail['errorCode'] ?? null)) {
                return $detail['errorCode'];
            }
        }

        $status = $response->json('error.status');

        return is_string($status) ? $status : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $token, PushMessage $message): array
    {
        $payload = [
            'token' => $token,
            'notification' => ['title' => $message->title, 'body' => $message->body],
        ];
        if ($message->data !== []) {
            $payload['data'] = $message->data;
        }

        return $payload;
    }

    private function sendUrl(): string
    {
        return 'https://fcm.googleapis.com/v1/projects/'.rawurlencode($this->projectId).'/messages:send';
    }

    /**
     * @throws ConnectionException
     * @throws RuntimeException with the HTTP status as code when the grant fails
     */
    private function accessToken(): string
    {
        $cached = Cache::get(self::CACHE_KEY);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $credentials = $this->credentials();
        $now = time();
        $assertion = JWT::encode([
            'iss' => $credentials['client_email'],
            'scope' => self::SCOPE,
            'aud' => self::TOKEN_URL,
            'iat' => $now,
            'exp' => $now + 3600,
        ], $credentials['private_key'], 'RS256');

        $response = Http::asForm()->timeout($this->timeoutSeconds)->post(self::TOKEN_URL, [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $assertion,
        ]);

        $token = $response->json('access_token');
        if (! $response->successful() || ! is_string($token) || $token === '') {
            throw new RuntimeException('FCM access token request failed.', $response->status());
        }

        $ttl = max(60, (int) $response->json('expires_in', 3600) - 300);
        Cache::put(self::CACHE_KEY, $token, $ttl);

        return $token;
    }

    /**
     * @return array{client_email: string, private_key: string}
     */
    private function credentials(): array
    {
        $json = is_readable($this->credentialsPath) ? file_get_contents($this->credentialsPath) : false;
        $data = is_string($json) ? json_decode($json, true) : null;

        if (! is_array($data) || ! is_string($data['client_email'] ?? null) || ! is_string($data['private_key'] ?? null)) {
            throw new RuntimeException('The FCM service account file is missing or invalid.', 400);
        }

        return ['client_email' => $data['client_email'], 'private_key' => $data['private_key']];
    }
}
