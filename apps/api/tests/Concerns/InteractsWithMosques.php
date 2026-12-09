<?php

namespace Tests\Concerns;

use App\Models\Mosque;
use App\Models\MosqueMembership;
use App\Models\PlatformRole;
use App\Models\Role;
use App\Models\UserProfile;
use App\Modules\Identity\Domain\Exceptions\InvalidSupabaseToken;
use App\Modules\Identity\Infrastructure\SupabaseJwtVerifier;
use Illuminate\Support\Str;
use stdClass;

/**
 * Fixtures for API feature tests. Real JWT verification is covered by
 * SupabaseAuthenticationTest; here the verifier is replaced by a fake that
 * treats the bearer token as the Supabase user id.
 */
trait InteractsWithMosques
{
    protected function fakeSupabaseVerifier(): void
    {
        $this->app->instance(SupabaseJwtVerifier::class, new class extends SupabaseJwtVerifier
        {
            public function verify(string $token): stdClass
            {
                if (! Str::isUuid($token)) {
                    throw new InvalidSupabaseToken('Invalid test token.');
                }

                return (object) ['sub' => $token];
            }
        });
    }

    protected function actingAsProfile(UserProfile $user): static
    {
        return $this->withToken($user->auth_user_id);
    }

    protected function profile(string $name = 'Test user'): UserProfile
    {
        return UserProfile::query()->create([
            'auth_user_id' => (string) Str::uuid(),
            'display_name' => $name,
            'preferred_locale' => 'ar',
        ]);
    }

    protected function platformAdmin(): UserProfile
    {
        $user = $this->profile('Platform admin');
        $role = PlatformRole::query()->where('code', 'platform_admin')->firstOrFail();
        $user->platformRoles()->attach($role->getKey());

        return $user;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function mosque(string $name, string $status = 'active', array $attributes = []): Mosque
    {
        return Mosque::query()->create([
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'status' => $status,
            ...$attributes,
        ]);
    }

    protected function membership(
        UserProfile $user,
        Mosque $mosque,
        string $roleCode,
        string $status = 'active',
    ): MosqueMembership {
        $role = Role::query()->where('code', $roleCode)->firstOrFail();

        return MosqueMembership::query()->create([
            'mosque_id' => $mosque->getKey(),
            'user_profile_id' => $user->getKey(),
            'role_id' => $role->getKey(),
            'status' => $status,
        ]);
    }
}
