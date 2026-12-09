<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ramadan_seasons', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('mosque_id');
            $table->string('label', 120);
            $table->smallInteger('hijri_year')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('timezone', 64);
            $table->string('status', 20)->default('draft');
            $table->uuid('created_by')->nullable();
            $table->timestampsTz();

            $table->index(['mosque_id', 'status', 'start_date']);
            $table->foreign('mosque_id')->references('id')->on('mosques')->cascadeOnDelete();
            $table->foreign('created_by')->references('id')->on('user_profiles')->nullOnDelete();
        });

        Schema::create('khatmah_plans', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('season_id');
            $table->string('name', 160);
            $table->text('description')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestampTz('published_at')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestampsTz();

            $table->index(['season_id', 'status']);
            $table->foreign('season_id')->references('id')->on('ramadan_seasons')->cascadeOnDelete();
            $table->foreign('created_by')->references('id')->on('user_profiles')->nullOnDelete();
        });

        Schema::create('khatmah_schedule_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('plan_id');
            $table->smallInteger('day_number');
            $table->date('schedule_date')->nullable();
            $table->string('prayer_slot', 30)->nullable();
            $table->smallInteger('display_order')->default(0);
            $table->smallInteger('juz_start')->nullable();
            $table->smallInteger('juz_end')->nullable();
            $table->text('reading_reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->unique(['plan_id', 'day_number', 'display_order']);
            $table->foreign('plan_id')->references('id')->on('khatmah_plans')->cascadeOnDelete();
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE ramadan_seasons ADD CONSTRAINT ramadan_seasons_dates_check CHECK (end_date >= start_date)');
        DB::statement(
            'ALTER TABLE ramadan_seasons ADD CONSTRAINT ramadan_seasons_status_check '
            ."CHECK (status IN ('draft', 'published', 'archived'))"
        );
        DB::statement(
            'ALTER TABLE khatmah_plans ADD CONSTRAINT khatmah_plans_status_check '
            ."CHECK (status IN ('draft', 'published', 'archived'))"
        );
        // MVP exposes one published plan per season.
        DB::statement(
            'CREATE UNIQUE INDEX khatmah_plans_one_published_per_season '
            ."ON khatmah_plans (season_id) WHERE status = 'published'"
        );
        DB::statement('ALTER TABLE khatmah_schedule_items ADD CONSTRAINT khatmah_items_day_check CHECK (day_number > 0)');
        DB::statement(
            'ALTER TABLE khatmah_schedule_items ADD CONSTRAINT khatmah_items_juz_check '
            .'CHECK ((juz_start IS NULL AND juz_end IS NULL) '
            .'OR (juz_start IS NOT NULL AND juz_end IS NOT NULL AND 1 <= juz_start AND juz_start <= juz_end AND juz_end <= 30))'
        );
        DB::statement(
            'ALTER TABLE khatmah_schedule_items ADD CONSTRAINT khatmah_items_prayer_slot_check '
            ."CHECK (prayer_slot IS NULL OR prayer_slot IN ('fajr', 'dhuhr', 'asr', 'maghrib', 'isha', 'other'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('khatmah_schedule_items');
        Schema::dropIfExists('khatmah_plans');
        Schema::dropIfExists('ramadan_seasons');
    }
};
