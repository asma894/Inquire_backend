<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The original enum only allowed excel/csv/google_sheets/mysql, so the
     * Firebase and API connectors had to masquerade as 'google_sheets' — which
     * made every Firebase/API dataset show up labelled "Google Sheets" in the
     * app. Widen the column to a plain string so each source keeps its real
     * type ('firebase', 'api', …).
     */
    public function up(): void
    {
        // Postgres implements enum() as a CHECK constraint; drop it explicitly
        // so the column can hold the new source types. MySQL/sqlite rebuild the
        // column cleanly via change() below.
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE datasets DROP CONSTRAINT IF EXISTS datasets_type_check');
        }

        Schema::table('datasets', function (Blueprint $table) {
            $table->string('type', 32)->change();
        });

        // Backfill rows that were forced to 'google_sheets' by the old enum.
        // The real source is recorded in description->source, so only rows that
        // actually came from Firebase/API get reclassified — genuine Google
        // Sheets datasets have no 'source' key and are left untouched.
        DB::table('datasets')
            ->where('type', 'google_sheets')
            ->orderBy('id')
            ->each(function ($row) {
                $source = json_decode($row->description ?? '', true)['source'] ?? null;
                if ($source === 'firebase' || $source === 'api') {
                    DB::table('datasets')->where('id', $row->id)->update(['type' => $source]);
                }
            });
    }

    public function down(): void
    {
        // No-op: reverting to the restrictive enum would reject existing
        // firebase/api rows.
    }
};
