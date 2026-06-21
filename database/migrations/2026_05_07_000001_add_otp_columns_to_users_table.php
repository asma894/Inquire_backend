<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email_otp')->nullable()->after('email_verified_at');
            $table->timestamp('email_otp_expires_at')->nullable()->after('email_otp');
            $table->boolean('two_factor_enabled')->default(false)->after('email_otp_expires_at');
            $table->string('two_factor_otp')->nullable()->after('two_factor_enabled');
            $table->timestamp('two_factor_otp_expires_at')->nullable()->after('two_factor_otp');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'email_otp',
                'email_otp_expires_at',
                'two_factor_enabled',
                'two_factor_otp',
                'two_factor_otp_expires_at',
            ]);
        });
    }
};
