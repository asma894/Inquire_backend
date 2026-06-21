<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_configs', function (Blueprint $table) {
            $table->string('deepseek_api_key', 200)->nullable()->after('gemini_enabled');
            $table->string('deepseek_model', 100)->default('deepseek-chat')->after('deepseek_api_key');
            $table->boolean('deepseek_enabled')->default(false)->after('deepseek_model');
        });
    }

    public function down(): void
    {
        Schema::table('ai_configs', function (Blueprint $table) {
            $table->dropColumn(['deepseek_api_key', 'deepseek_model', 'deepseek_enabled']);
        });
    }
};
