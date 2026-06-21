<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'signup_method')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            // How the user created their account
            // 'email' = registered via email/password on mobile app
            // 'google' = social login via Google
            // 'twitter' = social login via Twitter
            // 'admin' = created directly by superadmin in back-office
            $after = Schema::hasColumn('users', 'approval_status') ? 'approval_status' : 'status';
            $table->string('signup_method', 20)->default('email')->after($after);

            // Track last activity time for online status (more reliable than sessions table for API users)
            $table->timestamp('last_active_at')->nullable()->after('signup_method');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['signup_method', 'last_active_at']);
        });
    }
};
