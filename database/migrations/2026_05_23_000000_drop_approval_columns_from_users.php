<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'approval_status')) {
            return;
        }

        // SQLite rebuilds the table when dropping indexed columns; drop indexes first.
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            Schema::table('users', function (Blueprint $table) {
                $table->dropForeign(['approved_by']);
            });

            foreach ([
                'users_approval_status_index',
                'users_approval_status_created_at_index',
                'users_role_status_approval_status_index',
            ] as $index) {
                DB::statement("DROP INDEX IF EXISTS {$index}");
            }

            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn(['approval_status', 'approved_at', 'approved_by']);
            });

            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['approved_by']);
            $table->dropIndex(['approval_status', 'created_at']);
            $table->dropIndex(['role', 'status', 'approval_status']);
            $table->dropColumn(['approval_status', 'approved_at', 'approved_by']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('approval_status', 20)->default('pending')->after('status');
            $table->timestamp('approved_at')->nullable()->after('approval_status');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete()->after('approved_at');
            $table->index(['approval_status', 'created_at']);
            $table->index(['role', 'status', 'approval_status']);
        });
    }
};
