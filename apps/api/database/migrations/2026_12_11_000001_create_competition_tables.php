<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('competitions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('mosque_id');
            $table->uuid('season_id')->nullable();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->timestampTz('results_reveal_at')->nullable();
            $table->smallInteger('max_attempts')->default(1);
            $table->boolean('shuffle_questions')->default(false);
            $table->boolean('shuffle_options')->default(false);
            $table->timestampTz('published_at')->nullable();
            $table->timestampTz('closed_at')->nullable();
            $table->timestampTz('results_published_at')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestampsTz();

            $table->index(['mosque_id', 'status', 'starts_at']);
            $table->foreign('mosque_id')->references('id')->on('mosques')->cascadeOnDelete();
            $table->foreign('season_id')->references('id')->on('ramadan_seasons')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('user_profiles')->nullOnDelete();
        });

        Schema::create('competition_questions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('competition_id');
            $table->text('question_text');
            $table->string('question_type', 20);
            $table->decimal('points', 7, 2)->default(1);
            $table->smallInteger('display_order');
            $table->text('explanation')->nullable();
            $table->timestampsTz();

            $table->index(['competition_id', 'display_order']);
            $table->foreign('competition_id')->references('id')->on('competitions')->cascadeOnDelete();
        });

        Schema::create('question_options', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('question_id');
            $table->text('option_text');
            $table->smallInteger('display_order');
            $table->boolean('is_correct')->default(false);
            $table->timestampsTz();

            $table->unique(['question_id', 'display_order']);
            $table->foreign('question_id')->references('id')->on('competition_questions')->cascadeOnDelete();
        });

        Schema::create('competition_attempts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('competition_id');
            $table->uuid('user_profile_id');
            $table->smallInteger('attempt_number');
            $table->string('status', 20)->default('in_progress');
            $table->timestampTz('started_at');
            $table->timestampTz('submitted_at')->nullable();
            $table->decimal('score', 9, 2)->nullable();
            $table->decimal('max_score', 9, 2)->nullable();
            $table->timestampsTz();

            $table->unique(['competition_id', 'user_profile_id', 'attempt_number']);
            $table->index(['competition_id', 'status', 'score', 'submitted_at']);
            $table->foreign('competition_id')->references('id')->on('competitions')->cascadeOnDelete();
            $table->foreign('user_profile_id')->references('id')->on('user_profiles')->cascadeOnDelete();
        });

        // At most one unfinished attempt per participant (partial index: PostgreSQL and SQLite).
        DB::statement(
            'CREATE UNIQUE INDEX competition_attempts_one_in_progress '
            ."ON competition_attempts (competition_id, user_profile_id) WHERE status = 'in_progress'"
        );

        Schema::create('competition_answers', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('attempt_id');
            $table->uuid('question_id');
            $table->uuid('selected_option_id')->nullable();
            $table->boolean('is_correct')->nullable();
            $table->decimal('awarded_points', 7, 2)->default(0);
            $table->timestampTz('answered_at')->nullable();
            $table->timestampsTz();

            $table->unique(['attempt_id', 'question_id']);
            $table->foreign('attempt_id')->references('id')->on('competition_attempts')->cascadeOnDelete();
            $table->foreign('question_id')->references('id')->on('competition_questions')->cascadeOnDelete();
            $table->foreign('selected_option_id')->references('id')->on('question_options')->nullOnDelete();
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE competitions ADD CONSTRAINT competitions_window_check CHECK (ends_at > starts_at)');
        DB::statement('ALTER TABLE competitions ADD CONSTRAINT competitions_max_attempts_check CHECK (max_attempts > 0)');
        DB::statement(
            'ALTER TABLE competitions ADD CONSTRAINT competitions_status_check '
            ."CHECK (status IN ('draft', 'scheduled', 'open', 'closed', 'results_published', 'archived'))"
        );
        DB::statement(
            'ALTER TABLE competition_questions ADD CONSTRAINT competition_questions_type_check '
            ."CHECK (question_type IN ('single_choice', 'true_false'))"
        );
        DB::statement('ALTER TABLE competition_questions ADD CONSTRAINT competition_questions_points_check CHECK (points >= 0)');
        DB::statement(
            'ALTER TABLE competition_attempts ADD CONSTRAINT competition_attempts_status_check '
            ."CHECK (status IN ('in_progress', 'submitted', 'voided'))"
        );
        DB::statement('ALTER TABLE competition_attempts ADD CONSTRAINT competition_attempts_number_check CHECK (attempt_number > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('competition_answers');
        Schema::dropIfExists('competition_attempts');
        Schema::dropIfExists('question_options');
        Schema::dropIfExists('competition_questions');
        Schema::dropIfExists('competitions');
    }
};
