<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mosques', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name', 200);
            $table->string('slug', 180)->unique();
            $table->text('description')->nullable();
            $table->text('logo_path')->nullable();
            $table->text('address_text')->nullable();
            $table->string('city', 120)->nullable();
            $table->char('country_code', 2)->default('SA');
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->string('timezone', 64)->default('Asia/Riyadh');
            $table->string('public_phone', 20)->nullable();
            $table->string('status', 20)->default('pending');
            $table->uuid('created_by')->nullable();
            $table->timestampsTz();

            $table->index('status');
            $table->index('city');
            $table->foreign('created_by')->references('id')->on('user_profiles')->nullOnDelete();
        });

        Schema::create('mosque_memberships', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('mosque_id');
            $table->uuid('user_profile_id');
            $table->uuid('role_id');
            $table->string('status', 20)->default('invited');
            $table->uuid('created_by')->nullable();
            $table->timestampsTz();

            $table->unique(['mosque_id', 'user_profile_id', 'role_id']);
            $table->index(['user_profile_id', 'status']);
            $table->index(['mosque_id', 'status']);
            $table->foreign('mosque_id')->references('id')->on('mosques')->cascadeOnDelete();
            $table->foreign('user_profile_id')->references('id')->on('user_profiles')->cascadeOnDelete();
            $table->foreign('role_id')->references('id')->on('roles')->restrictOnDelete();
            $table->foreign('created_by')->references('id')->on('user_profiles')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mosque_memberships');
        Schema::dropIfExists('mosques');
    }
};
