<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            // Store the real dataset FK so resume works
            $table->foreignId('dataset_id')
                ->nullable()
                ->after('dataset_name')
                ->constrained('datasets')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropForeign(['dataset_id']);
            $table->dropColumn('dataset_id');
        });
    }
};
