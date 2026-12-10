<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes from the Phase 6 performance review:
 * - the public directory filters by status and sorts by name;
 * - retention and the stale-delivery sweep scan by time;
 * - PostgreSQL does not index foreign keys automatically, so cascading
 *   deletes of questions, users and seasons would scan child tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mosques', function (Blueprint $table): void {
            $table->index(['status', 'name']);
            $table->dropIndex(['status']);
        });

        Schema::table('competition_answers', function (Blueprint $table): void {
            $table->index('question_id');
        });

        Schema::table('competition_attempts', function (Blueprint $table): void {
            $table->index('user_profile_id');
        });

        Schema::table('competitions', function (Blueprint $table): void {
            $table->index('season_id');
        });

        Schema::table('notification_deliveries', function (Blueprint $table): void {
            $table->index(['status', 'updated_at']);
            $table->index('created_at');
        });

        Schema::table('device_tokens', function (Blueprint $table): void {
            $table->index(['revoked_at', 'last_seen_at']);
        });

        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', fn (Blueprint $table) => $table->dropIndex(['created_at']));
        Schema::table('device_tokens', fn (Blueprint $table) => $table->dropIndex(['revoked_at', 'last_seen_at']));
        Schema::table('notification_deliveries', function (Blueprint $table): void {
            $table->dropIndex(['created_at']);
            $table->dropIndex(['status', 'updated_at']);
        });
        Schema::table('competitions', fn (Blueprint $table) => $table->dropIndex(['season_id']));
        Schema::table('competition_attempts', fn (Blueprint $table) => $table->dropIndex(['user_profile_id']));
        Schema::table('competition_answers', fn (Blueprint $table) => $table->dropIndex(['question_id']));
        Schema::table('mosques', function (Blueprint $table): void {
            $table->index(['status']);
            $table->dropIndex(['status', 'name']);
        });
    }
};
