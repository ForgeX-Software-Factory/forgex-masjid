<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mosque_follows', function (Blueprint $table): void {
            $table->uuid('mosque_id');
            $table->uuid('user_profile_id');
            $table->timestampTz('created_at')->useCurrent();

            $table->primary(['mosque_id', 'user_profile_id']);
            $table->index(['user_profile_id', 'created_at']);
            $table->foreign('mosque_id')->references('id')->on('mosques')->cascadeOnDelete();
            $table->foreign('user_profile_id')->references('id')->on('user_profiles')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mosque_follows');
    }
};
