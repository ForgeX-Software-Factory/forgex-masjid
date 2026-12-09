<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_tokens', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('user_profile_id');
            $table->text('token')->unique();
            $table->string('platform', 20);
            $table->timestampTz('last_seen_at');
            $table->timestampTz('revoked_at')->nullable();
            $table->timestampsTz();

            $table->index(['user_profile_id', 'revoked_at']);
            $table->foreign('user_profile_id')->references('id')->on('user_profiles')->cascadeOnDelete();
        });

        Schema::create('notification_deliveries', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('user_profile_id');
            $table->uuid('mosque_id')->nullable();
            $table->uuid('announcement_id')->nullable();
            $table->string('campaign_key', 180);
            $table->string('status', 20)->default('queued');
            $table->text('provider_message_id')->nullable();
            $table->smallInteger('attempts')->default(0);
            // A worker claims a queued delivery before sending; a stale claim can be retaken.
            $table->timestampTz('claimed_at')->nullable();
            $table->timestampTz('sent_at')->nullable();
            $table->string('failure_reason', 120)->nullable();
            $table->timestampsTz();

            // Idempotency: one delivery per person per campaign.
            $table->unique(['user_profile_id', 'campaign_key']);
            $table->index(['campaign_key', 'status']);
            $table->index(['announcement_id', 'status']);
            $table->foreign('user_profile_id')->references('id')->on('user_profiles')->cascadeOnDelete();
            $table->foreign('mosque_id')->references('id')->on('mosques')->nullOnDelete();
            $table->foreign('announcement_id')->references('id')->on('announcements')->nullOnDelete();
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(
            'ALTER TABLE device_tokens ADD CONSTRAINT device_tokens_platform_check '
            ."CHECK (platform IN ('android', 'ios', 'web'))"
        );
        DB::statement(
            'ALTER TABLE notification_deliveries ADD CONSTRAINT notification_deliveries_status_check '
            ."CHECK (status IN ('queued', 'sent', 'failed'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_deliveries');
        Schema::dropIfExists('device_tokens');
    }
};
