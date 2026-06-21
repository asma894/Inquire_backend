<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_configs', function (Blueprint $table) {
            // Remove grok
            $table->dropColumn(['grok_api_key', 'grok_model']);

            // Remove deepseek
            $table->dropColumn(['deepseek_api_key', 'deepseek_model', 'deepseek_enabled']);

            // Add groq
            $table->string('groq_api_key', 200)->nullable()->after('gemini_enabled');
            $table->string('groq_model', 100)->default('llama-3.3-70b-versatile')->after('groq_api_key');
            $table->boolean('groq_enabled')->default(false)->after('groq_model');

            // Add openrouter
            $table->string('openrouter_api_key', 200)->nullable()->after('groq_enabled');
            $table->string('openrouter_model', 100)->default('meta-llama/llama-3.3-70b-instruct:free')->after('openrouter_api_key');
            $table->boolean('openrouter_enabled')->default(false)->after('openrouter_model');
        });

        // Update any existing rows that had grok/deepseek as active provider
        DB::table('ai_configs')->where('active_provider', 'grok')->update(['active_provider' => 'groq']);
        DB::table('ai_configs')->where('active_provider', 'deepseek')->update(['active_provider' => 'groq']);
        DB::table('ai_configs')->where('fallback_provider', 'grok')->update(['fallback_provider' => null]);
        DB::table('ai_configs')->where('fallback_provider', 'deepseek')->update(['fallback_provider' => null]);
    }

    public function down(): void
    {
        Schema::table('ai_configs', function (Blueprint $table) {
            $table->dropColumn(['groq_api_key', 'groq_model', 'groq_enabled']);
            $table->dropColumn(['openrouter_api_key', 'openrouter_model', 'openrouter_enabled']);
            $table->string('grok_api_key', 200)->nullable();
            $table->string('grok_model', 50)->default('grok-3-mini');
            $table->string('deepseek_api_key', 200)->nullable();
            $table->string('deepseek_model', 50)->default('deepseek-chat');
            $table->boolean('deepseek_enabled')->default(false);
        });
    }
};
