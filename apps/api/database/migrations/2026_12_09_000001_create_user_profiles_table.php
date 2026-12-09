<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_profiles', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('auth_user_id')->unique();
            $table->string('display_name', 120);
            $table->string('preferred_locale', 10)->default('ar');
            $table->text('avatar_path')->nullable();
            $table->string('phone_e164', 20)->nullable();
            $table->timestampTz('phone_verified_at')->nullable();
            $table->timestampsTz();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                'ALTER TABLE user_profiles ADD CONSTRAINT user_profiles_auth_user_id_foreign '
                .'FOREIGN KEY (auth_user_id) REFERENCES auth.users (id) ON DELETE CASCADE'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_profiles');
    }
};
