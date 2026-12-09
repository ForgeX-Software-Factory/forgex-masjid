<?php

namespace App\Modules\Identity\Presentation\Http\Middleware;

use App\Modules\Identity\Application\ProvisionUserProfile;
use App\Modules\Identity\Domain\Exceptions\InvalidSupabaseToken;
use App\Modules\Identity\Domain\Exceptions\SupabaseAuthConfigurationException;
use App\Modules\Identity\Domain\Exceptions\SupabaseJwksUnavailable;
use App\Modules\Identity\Infrastructure\SupabaseJwtVerifier;
use Illuminate\Auth\AuthManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateSupabase
{
    public function __construct(
        private readonly SupabaseJwtVerifier $verifier,
        private readonly ProvisionUserProfile $provisionUserProfile,
        private readonly AuthManager $auth,
    ) {}

    public function handle(Request $request, \Closure $next): Response
    {
        $token = $request->bearerToken();

        if ($token === null || $token === '') {
            return $this->error('UNAUTHENTICATED', 'A valid bearer token is required.', 401);
        }

        try {
            $claims = $this->verifier->verify($token);
        } catch (InvalidSupabaseToken) {
            return $this->error('UNAUTHENTICATED', 'The bearer token is invalid or expired.', 401);
        } catch (SupabaseAuthConfigurationException|SupabaseJwksUnavailable $exception) {
            report($exception);

            return $this->error('AUTH_PROVIDER_UNAVAILABLE', 'Authentication is temporarily unavailable.', 503);
        }

        $profile = $this->provisionUserProfile->provision($claims);
        $this->auth->setUser($profile);

        return $next($request);
    }

    private function error(string $code, string $message, int $status): JsonResponse
    {
        return response()->json([
            'error' => [
                'code' => $code,
                'message' => $message,
                'details' => (object) [],
            ],
        ], $status);
    }
}
