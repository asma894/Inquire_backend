<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dataset_providers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->json('config')->nullable();
            $table->string('icon')->nullable();
            $table->integer('sort_order')->default(0);
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        // Remove columns that were cleaned up in the original alter migration
        Schema::table('dataset_providers', function (Blueprint $table) {
            $table->dropColumn(['description', 'config', 'icon', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dataset_providers');
    }
};
