<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('mosque_id');
            $table->string('title', 200);
            $table->text('body');
            // Reserved for announcement images; uploads need a storage decision first.
            $table->text('image_path')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestampTz('publish_at')->nullable();
            $table->timestampTz('expires_at')->nullable();
            $table->boolean('notify_followers')->default(false);
            // Set once, atomically, when the follower notification campaign is claimed.
            $table->timestampTz('notification_dispatched_at')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestampsTz();

            $table->index(['mosque_id', 'status', 'publish_at']);
            $table->index(['status', 'notify_followers', 'notification_dispatched_at']);
            $table->foreign('mosque_id')->references('id')->on('mosques')->cascadeOnDelete();
            $table->foreign('created_by')->references('id')->on('user_profiles')->nullOnDelete();
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(
            'ALTER TABLE announcements ADD CONSTRAINT announcements_status_check '
            ."CHECK (status IN ('draft', 'scheduled', 'published', 'archived'))"
        );
        DB::statement(
            'ALTER TABLE announcements ADD CONSTRAINT announcements_window_check '
            .'CHECK (expires_at IS NULL OR publish_at IS NULL OR expires_at > publish_at)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
