<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('datasets', function (Blueprint $table) {
            $table->json('cached_analysis')->nullable()->after('preview_rows');
            $table->json('ai_insights')->nullable()->after('cached_analysis');
        });
    }

    public function down(): void
    {
        Schema::table('datasets', function (Blueprint $table) {
            $table->dropColumn(['cached_analysis', 'ai_insights']);
        });
    }
};
