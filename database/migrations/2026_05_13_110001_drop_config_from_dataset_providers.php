<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dataset_providers', function (Blueprint $table) {
            $table->dropColumn('config');
        });
    }

    public function down(): void
    {
        Schema::table('dataset_providers', function (Blueprint $table) {
            $table->text('config')->nullable()->after('is_enabled');
        });
    }
};
