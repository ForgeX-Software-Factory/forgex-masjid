<?php

namespace App\Modules\Identity\Infrastructure;

use App\Modules\Identity\Domain\Exceptions\InvalidSupabaseToken;
use App\Modules\Identity\Domain\Exceptions\SupabaseAuthConfigurationException;
use App\Modules\Identity\Domain\Exceptions\SupabaseJwksUnavailable;
use DomainException;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use InvalidArgumentException;
use JsonException;
use stdClass;
use TypeError;
use UnexpectedValueException;

class SupabaseJwtVerifier
{
    private const UNKNOWN_KEY_REFRESH_COOLDOWN_SECONDS = 5;

    private const SUPPORTED_ALGORITHMS = [
        'ES256',
        'ES384',
        'EdDSA',
        'RS256',
        'RS384',
        'RS512',
    ];

    public function verify(string $token): stdClass
    {
        $settings = $this->settings();
        $header = $this->parseHeader($token);
        $algorithm = $header['alg'] ?? null;
        $keyId = $header['kid'] ?? null;

        if (! is_string($algorithm) || ! in_array($algorithm, $settings['algorithms'], true)) {
            throw new InvalidSupabaseToken('The token algorithm is not allowed.');
        }

        if (! is_string($keyId) || $keyId === '') {
            throw new InvalidSupabaseToken('The token key identifier is missing.');
        }

        $keyData = $this->findKey($this->fetchJwks($settings['jwks_url']), $keyId);

        if ($keyData === null) {
            $keyData = $this->refreshJwksForUnknownKey($settings['jwks_url'], $keyId);
        }

        if ($keyData === null) {
            throw new InvalidSupabaseToken('The token signing key is not recognized.');
        }

        if (isset($keyData['alg']) && $keyData['alg'] !== $algorithm) {
            throw new InvalidSupabaseToken('The token algorithm does not match its signing key.');
        }

        $keyData['alg'] = $algorithm;

        if (! $this->keyTypeMatchesAlgorithm($keyData['kty'] ?? null, $algorithm)) {
            throw new InvalidSupabaseToken('The token signing key type is not supported.');
        }

        try {
            $key = JWK::parseKey($keyData, $algorithm);
        } catch (DomainException|InvalidArgumentException|TypeError|UnexpectedValueException $exception) {
            throw new SupabaseJwksUnavailable('The Supabase JWKS contains an invalid signing key.', 0, $exception);
        }

        if (! $key instanceof Key) {
            throw new SupabaseJwksUnavailable('The Supabase JWKS contains an unsupported signing key.');
        }

        try {
            $verifiedHeader = new stdClass;
            $claims = JWT::decode($token, $key, $verifiedHeader);
        } catch (DomainException|InvalidArgumentException|UnexpectedValueException $exception) {
            throw new InvalidSupabaseToken('The bearer token is invalid.', 0, $exception);
        }

        $this->assertClaims($claims, $settings);

        return $claims;
    }

    private function settings(): array
    {
        $url = rtrim((string) config('services.supabase.url'), '/');
        $issuer = (string) (config('services.supabase.issuer') ?: $url.'/auth/v1');
        $jwksUrl = (string) (config('services.supabase.jwks_url') ?: $url.'/auth/v1/.well-known/jwks.json');
        $audience = (string) config('services.supabase.audience');
        $algorithms = config('services.supabase.allowed_algorithms');

        if ($url === '' || $audience === '' || ! is_array($algorithms) || $algorithms === []) {
            throw new SupabaseAuthConfigurationException('Supabase URL, JWT audience, and allowed signing algorithms must be configured.');
        }

        if (array_diff($algorithms, self::SUPPORTED_ALGORITHMS) !== []) {
            throw new SupabaseAuthConfigurationException('The configured Supabase signing algorithm is unsupported.');
        }

        foreach ([$url, $issuer, $jwksUrl] as $httpsUrl) {
            $parts = parse_url($httpsUrl);
            if ($parts === false || ($parts['scheme'] ?? null) !== 'https' || empty($parts['host'])) {
                throw new SupabaseAuthConfigurationException('Supabase URL, issuer, and JWKS URL must use HTTPS.');
            }
        }

        return [
            'issuer' => $issuer,
            'jwks_url' => $jwksUrl,
            'audience' => $audience,
            'algorithms' => $algorithms,
        ];
    }

    private function parseHeader(string $token): array
    {
        $segments = explode('.', $token);

        if (count($segments) !== 3) {
            throw new InvalidSupabaseToken('The bearer token is malformed.');
        }

        $encodedHeader = strtr($segments[0], '-_', '+/');
        $encodedHeader .= str_repeat('=', (4 - strlen($encodedHeader) % 4) % 4);
        $decodedHeader = base64_decode($encodedHeader, true);

        if ($decodedHeader === false) {
            throw new InvalidSupabaseToken('The bearer token header is malformed.');
        }

        try {
            $header = json_decode($decodedHeader, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidSupabaseToken('The bearer token header is malformed.', 0, $exception);
        }

        if (! is_array($header)) {
            throw new InvalidSupabaseToken('The bearer token header is malformed.');
        }

        return $header;
    }

    private function fetchJwks(string $url): array
    {
        $cacheKey = $this->cacheKey($url);
        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return $cached;
        }

        try {
            $response = Http::acceptJson()->timeout(4)->get($url);
        } catch (ConnectionException $exception) {
            throw new SupabaseJwksUnavailable('Could not reach the Supabase signing-key endpoint.', 0, $exception);
        }

        if (! $response->successful()) {
            throw new SupabaseJwksUnavailable('The Supabase signing-key endpoint returned an unsuccessful response.');
        }

        $jwks = $response->json();
        if (! is_array($jwks) || ! is_array($jwks['keys'] ?? null)) {
            throw new SupabaseJwksUnavailable('The Supabase signing-key response is malformed.');
        }

        $cacheSeconds = max(1, (int) config('services.supabase.jwks_cache_seconds', 300));
        Cache::put($cacheKey, $jwks, now()->addSeconds($cacheSeconds));

        return $jwks;
    }

    private function refreshJwksForUnknownKey(string $url, string $keyId): ?array
    {
        $cacheKey = $this->cacheKey($url);
        $refreshKey = $cacheKey.':unknown-key-refresh';

        if (! Cache::add(
            $refreshKey,
            true,
            now()->addSeconds(self::UNKNOWN_KEY_REFRESH_COOLDOWN_SECONDS),
        )) {
            $cached = Cache::get($cacheKey);

            return is_array($cached) ? $this->findKey($cached, $keyId) : null;
        }

        Cache::forget($cacheKey);

        return $this->findKey($this->fetchJwks($url), $keyId);
    }

    private function findKey(array $jwks, string $keyId): ?array
    {
        foreach ($jwks['keys'] as $key) {
            if (is_array($key) && isset($key['kid']) && hash_equals((string) $key['kid'], $keyId)) {
                return $key;
            }
        }

        return null;
    }

    private function keyTypeMatchesAlgorithm(mixed $keyType, string $algorithm): bool
    {
        return match ($algorithm) {
            'ES256', 'ES384' => $keyType === 'EC',
            'EdDSA' => $keyType === 'OKP',
            'RS256', 'RS384', 'RS512' => $keyType === 'RSA',
            default => false,
        };
    }

    private function assertClaims(stdClass $claims, array $settings): void
    {
        if (! isset($claims->exp) || ! is_numeric($claims->exp)) {
            throw new InvalidSupabaseToken('The token expiration claim is missing.');
        }

        if (! isset($claims->iss) || ! is_string($claims->iss) || ! hash_equals($settings['issuer'], $claims->iss)) {
            throw new InvalidSupabaseToken('The token issuer is invalid.');
        }

        $audiences = is_array($claims->aud ?? null) ? $claims->aud : [$claims->aud ?? null];
        if (! in_array($settings['audience'], $audiences, true)) {
            throw new InvalidSupabaseToken('The token audience is invalid.');
        }

        if (($claims->role ?? null) !== 'authenticated') {
            throw new InvalidSupabaseToken('The token is not an authenticated user token.');
        }

        if (! isset($claims->sub) || ! is_string($claims->sub) || ! Str::isUuid($claims->sub)) {
            throw new InvalidSupabaseToken('The token subject is invalid.');
        }
    }

    private function cacheKey(string $url): string
    {
        return 'supabase:jwks:'.hash('sha256', $url);
    }
}
