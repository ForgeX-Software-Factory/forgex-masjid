<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\PlatformRole;
use App\Models\Role;
use Illuminate\Database\Seeder;

class AccessControlSeeder extends Seeder
{
    public function run(): void
    {
        PlatformRole::query()->firstOrCreate(
            ['code' => 'platform_admin'],
            ['name' => 'Platform administrator'],
        );

        $permissionDescriptions = [
            'mosque.update' => 'Update mosque profile and settings.',
            'members.manage' => 'Manage mosque memberships.',
            'khatmah.manage' => 'Manage Ramadan seasons and khatmah plans.',
            'competition.manage' => 'Manage mosque competitions.',
            'announcement.publish' => 'Create and publish mosque announcements.',
        ];

        $permissions = [];
        foreach ($permissionDescriptions as $code => $description) {
            $permissions[$code] = Permission::query()->firstOrCreate(
                ['code' => $code],
                ['description' => $description],
            );
        }

        $mosqueAdmin = Role::query()->firstOrCreate(
            ['code' => 'mosque_admin'],
            ['name' => 'Mosque administrator', 'scope' => 'mosque'],
        );
        $mosqueAdmin->permissions()->sync(array_map(
            static fn (Permission $permission): string => $permission->getKey(),
            $permissions,
        ));

        $contentManager = Role::query()->firstOrCreate(
            ['code' => 'content_manager'],
            ['name' => 'Content manager', 'scope' => 'mosque'],
        );
        $contentManager->permissions()->sync(array_map(
            static fn (string $code): string => $permissions[$code]->getKey(),
            ['khatmah.manage', 'competition.manage', 'announcement.publish'],
        ));
    }
}
