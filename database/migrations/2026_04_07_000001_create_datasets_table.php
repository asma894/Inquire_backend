<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('datasets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->enum('type', ['excel', 'csv', 'google_sheets', 'mysql']);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('records')->default(0);
            $table->enum('status', ['active', 'processing', 'error'])->default('processing');
            $table->enum('access', ['full', 'read_only'])->default('full');
            $table->string('file_path')->nullable();   // for excel/csv
            $table->text('sheet_url')->nullable();     // for google_sheets
            $table->json('preview_columns')->nullable(); // ["col1","col2",...]
            $table->json('preview_rows')->nullable();    // [["v1","v2"],[...]]
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('datasets');
    }
};
