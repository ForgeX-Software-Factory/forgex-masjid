<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_roles', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('code', 80)->unique();
            $table->string('name', 120);
        });

        Schema::create('platform_user_roles', function (Blueprint $table): void {
            $table->uuid('user_profile_id');
            $table->uuid('platform_role_id');
            $table->uuid('assigned_by')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->primary(['user_profile_id', 'platform_role_id']);
            $table->foreign('user_profile_id')->references('id')->on('user_profiles')->cascadeOnDelete();
            $table->foreign('platform_role_id')->references('id')->on('platform_roles')->cascadeOnDelete();
            $table->foreign('assigned_by')->references('id')->on('user_profiles')->nullOnDelete();
        });

        Schema::create('roles', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('code', 80)->unique();
            $table->string('name', 120);
            $table->string('scope', 20)->default('mosque');
        });

        Schema::create('permissions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('code', 120)->unique();
            $table->string('description', 255);
        });

        Schema::create('role_permissions', function (Blueprint $table): void {
            $table->uuid('role_id');
            $table->uuid('permission_id');

            $table->primary(['role_id', 'permission_id']);
            $table->foreign('role_id')->references('id')->on('roles')->cascadeOnDelete();
            $table->foreign('permission_id')->references('id')->on('permissions')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('platform_user_roles');
        Schema::dropIfExists('platform_roles');
    }
};
