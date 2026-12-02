<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * General North America (2026-11-30): the festival calendar becomes a US and Canada public
 * holiday calendar with no religious content. Old entries (national days of five countries,
 * Islamic dates) are removed; `holidays:import` and the seeder add the holidays.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('festivals')->delete();
    }

    public function down(): void
    {
        // Removed entries cannot be restored.
    }
};
