<?php

namespace App\Console\Commands;

use App\Models\PlatformRole;
use App\Models\UserProfile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GrantPlatformAdmin extends Command
{
    protected $signature = 'forgex:grant-platform-admin {authUserId} {--confirm}';

    protected $description = 'Grant the platform administrator role to an existing user profile.';

    public function handle(): int
    {
        $authUserId = (string) $this->argument('authUserId');

        if (! $this->option('confirm')) {
            $this->error('This privileged change requires the --confirm option.');

            return self::FAILURE;
        }

        if (! Str::isUuid($authUserId)) {
            $this->error('The Supabase Auth user ID must be a UUID.');

            return self::FAILURE;
        }

        $profile = UserProfile::query()->where('auth_user_id', $authUserId)->first();
        if ($profile === null) {
            $this->error('No profile exists for this user. The user must authenticate once before promotion.');

            return self::FAILURE;
        }

        $role = PlatformRole::query()->where('code', 'platform_admin')->first();
        if ($role === null) {
            $this->error('The platform roles have not been seeded. Run `php artisan db:seed` first.');

            return self::FAILURE;
        }

        $alreadyAssigned = $profile->platformRoles()
            ->where('platform_roles.id', $role->getKey())
            ->exists();

        if ($alreadyAssigned) {
            $this->info('This user is already a platform administrator.');

            return self::SUCCESS;
        }

        DB::transaction(fn () => $profile->platformRoles()->syncWithoutDetaching([$role->getKey()]));

        $this->info('Platform administrator role granted.');

        return self::SUCCESS;
    }
}
