<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');                          // "Simple", "Pro", "Business"
            $table->string('slug')->unique();                // "simple", "pro", "business"
            $table->string('interval');                      // "month" | "year"
            $table->decimal('price', 10, 2)->default(0);    // 0 for free/trial
            $table->boolean('is_trial_eligible')->default(false); // only "simple" = true
            $table->json('features')->nullable();            // {"max_datasets": 3, "ai_messages": 50}
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
