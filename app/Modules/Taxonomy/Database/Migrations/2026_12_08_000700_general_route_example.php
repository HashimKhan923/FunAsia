<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** The travel route example is general now (FunAsia is for all of North America). */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('attribute_definitions')->where('help', 'like', '%Lahore%')
            ->update(['help' => 'For example DFW → Cancún, or Toronto → London via Reykjavik.']);
    }

    public function down(): void
    {
        // Nothing to restore.
    }
};
