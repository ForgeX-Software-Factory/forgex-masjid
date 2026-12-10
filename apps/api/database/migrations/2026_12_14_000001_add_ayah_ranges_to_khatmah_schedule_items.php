<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Schedule rows may name an exact ayah range (ADR-013), stored as global ayah
 * positions 1..6236 in mushaf order. Rows without a range keep working.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('khatmah_schedule_items', function (Blueprint $table): void {
            $table->smallInteger('ayah_start')->nullable()->after('juz_end');
            $table->smallInteger('ayah_end')->nullable()->after('ayah_start');
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(
            'ALTER TABLE khatmah_schedule_items ADD CONSTRAINT khatmah_items_ayah_check '
            .'CHECK ((ayah_start IS NULL AND ayah_end IS NULL) '
            .'OR (ayah_start IS NOT NULL AND ayah_end IS NOT NULL AND 1 <= ayah_start AND ayah_start <= ayah_end AND ayah_end <= 6236))'
        );
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE khatmah_schedule_items DROP CONSTRAINT IF EXISTS khatmah_items_ayah_check');
        }

        Schema::table('khatmah_schedule_items', function (Blueprint $table): void {
            $table->dropColumn(['ayah_start', 'ayah_end']);
        });
    }
};
