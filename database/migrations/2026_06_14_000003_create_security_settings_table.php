<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('security_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('lockout_enabled')->default(true);
            $table->unsignedSmallInteger('max_attempts')->default(5);
            $table->unsignedSmallInteger('window_minutes')->default(10);
            $table->enum('lockout_type', ['permanent', 'temporary'])->default('permanent');
            $table->unsignedSmallInteger('lockout_duration_minutes')->default(30);
            $table->unsignedSmallInteger('warn_after_attempts')->default(3);
            $table->timestamps();
        });

        // Seed the single configuration row.
        DB::table('security_settings')->insert([
            'lockout_enabled' => true,
            'max_attempts' => 5,
            'window_minutes' => 10,
            'lockout_type' => 'permanent',
            'lockout_duration_minutes' => 30,
            'warn_after_attempts' => 3,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('security_settings');
    }
};
