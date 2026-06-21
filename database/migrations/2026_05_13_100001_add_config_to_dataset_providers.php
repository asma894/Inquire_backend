<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dataset_providers', function (Blueprint $table) {
            $table->json('config')->nullable()->after('is_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('dataset_providers', function (Blueprint $table) {
            $table->dropColumn('config');
        });
    }
};
