<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('currency', 10)->default('USD');
            // "pending" | "approved" | "rejected"
            $table->string('status')->default('pending');
            $table->string('reference')->nullable();       // user-provided receipt / tx ref
            $table->string('gateway')->nullable();         // "manual" | "stripe" | etc — future-proof
            $table->text('gateway_payload')->nullable();   // raw gateway response when integrated
            $table->text('admin_notes')->nullable();       // reason for rejection etc
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
