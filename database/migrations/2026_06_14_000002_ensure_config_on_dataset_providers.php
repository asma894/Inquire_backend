<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('dataset_providers', 'config')) {
            return;
        }

        Schema::table('dataset_providers', function (Blueprint $table) {
            $table->json('config')->nullable()->after('is_enabled');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('dataset_providers', 'config')) {
            return;
        }

        Schema::table('dataset_providers', function (Blueprint $table) {
            $table->dropColumn('config');
        });
    }
};
