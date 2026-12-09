<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(
            'ALTER TABLE mosques ADD CONSTRAINT mosques_status_check '
            ."CHECK (status IN ('pending', 'active', 'suspended', 'archived'))"
        );
        DB::statement(
            'ALTER TABLE mosques ADD CONSTRAINT mosques_coordinates_check '
            .'CHECK ((latitude IS NULL OR latitude BETWEEN -90 AND 90) '
            .'AND (longitude IS NULL OR longitude BETWEEN -180 AND 180))'
        );
        DB::statement(
            'ALTER TABLE mosque_memberships ADD CONSTRAINT mosque_memberships_status_check '
            ."CHECK (status IN ('invited', 'active', 'revoked'))"
        );
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE mosque_memberships DROP CONSTRAINT IF EXISTS mosque_memberships_status_check');
        DB::statement('ALTER TABLE mosques DROP CONSTRAINT IF EXISTS mosques_coordinates_check');
        DB::statement('ALTER TABLE mosques DROP CONSTRAINT IF EXISTS mosques_status_check');
    }
};
