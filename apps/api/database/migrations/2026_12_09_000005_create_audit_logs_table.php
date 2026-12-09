<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('actor_user_profile_id')->nullable();
            $table->uuid('mosque_id')->nullable();
            $table->string('action', 120);
            $table->string('subject_type', 120);
            $table->uuid('subject_id')->nullable();
            $table->jsonb('metadata')->default('{}');
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['mosque_id', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
            $table->foreign('actor_user_profile_id')->references('id')->on('user_profiles')->nullOnDelete();
            $table->foreign('mosque_id')->references('id')->on('mosques')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
