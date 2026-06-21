<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ai_configs')) {
            // Fresh install — create the table in its final form directly
            Schema::create('ai_configs', function (Blueprint $table) {
                $table->id();
                $table->string('active_provider', 20)->default('grok');
                $table->string('grok_api_key', 200)->nullable();
                $table->string('grok_model', 50)->default('grok-3-mini');
                $table->string('openai_api_key', 200)->nullable();
                $table->string('openai_model', 50)->default('gpt-4o-mini');
                $table->boolean('openai_enabled')->default(false);
                $table->string('claude_api_key', 200)->nullable();
                $table->string('claude_model', 50)->default('claude-sonnet-4-6');
                $table->boolean('claude_enabled')->default(false);
                $table->string('gemini_api_key', 200)->nullable();
                $table->string('gemini_model', 50)->default('gemini-2.0-flash');
                $table->boolean('gemini_enabled')->default(false);
                $table->string('deepseek_api_key', 200)->nullable();
                $table->string('deepseek_model', 50)->default('deepseek-chat');
                $table->boolean('deepseek_enabled')->default(false);
                $table->float('temperature')->default(0.7);
                $table->integer('max_tokens')->default(1000);
                $table->text('system_prompt')->nullable();
                $table->timestamps();
            });

            return;
        }

        // Existing install — alter the old table schema
        Schema::table('ai_configs', function (Blueprint $table) {
            $columns = Schema::getColumnListing('ai_configs');

            if (in_array('provider', $columns)) {
                $table->dropColumn('provider');
            }
            if (in_array('openai_model', $columns)) {
                $table->dropColumn('openai_model');
            }
            if (in_array('claude_model', $columns)) {
                $table->dropColumn('claude_model');
            }

            $table->string('active_provider', 20)->default('grok')->after('id');
            $table->string('grok_api_key', 200)->nullable()->after('active_provider');
            $table->string('grok_model', 50)->default('grok-3-mini')->after('grok_api_key');
            $table->string('openai_api_key', 200)->nullable()->after('grok_model');
            $table->string('openai_model', 50)->default('gpt-4o-mini')->after('openai_api_key');
            $table->boolean('openai_enabled')->default(false)->after('openai_model');
            $table->string('claude_api_key', 200)->nullable()->after('openai_enabled');
            $table->string('claude_model', 50)->default('claude-sonnet-4-6')->after('claude_api_key');
            $table->boolean('claude_enabled')->default(false)->after('claude_model');
            $table->string('gemini_api_key', 200)->nullable()->after('claude_enabled');
            $table->string('gemini_model', 50)->default('gemini-2.0-flash')->after('gemini_api_key');
            $table->boolean('gemini_enabled')->default(false)->after('gemini_model');
            $table->string('deepseek_api_key', 200)->nullable()->after('gemini_enabled');
            $table->string('deepseek_model', 50)->default('deepseek-chat')->after('deepseek_api_key');
            $table->boolean('deepseek_enabled')->default(false)->after('deepseek_model');
        });
    }

    public function down(): void
    {
        Schema::table('ai_configs', function (Blueprint $table) {
            $table->dropColumn([
                'active_provider',
                'grok_api_key', 'grok_model',
                'openai_api_key', 'openai_model', 'openai_enabled',
                'claude_api_key', 'claude_model', 'claude_enabled',
                'gemini_api_key', 'gemini_model', 'gemini_enabled',
                'deepseek_api_key', 'deepseek_model', 'deepseek_enabled',
            ]);

            // Restore originals
            $table->string('provider', 20)->default('openai');
            $table->string('openai_model', 50)->default('gpt-4o-mini');
            $table->string('claude_model', 50)->default('claude-opus-4-6');
        });
    }
};
