<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** No religious content (2026-11-30): questions filed under the old "faith" topic move to "general". */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('questions')->where('topic', 'faith')->update(['topic' => 'general']);
    }

    public function down(): void
    {
        // Not reversible: the topic no longer exists.
    }
};
