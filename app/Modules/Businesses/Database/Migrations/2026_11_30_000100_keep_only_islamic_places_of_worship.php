<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** The site lists Islamic places of worship only: remove every other place of worship. */
return new class extends Migration
{
    public function up(): void
    {
        $ids = DB::table('businesses')
            ->where('category', 'worship')
            ->where(fn ($q) => $q->whereNull('faith')->orWhere('faith', '!=', 'muslim'))
            ->pluck('id');

        DB::table('business_claims')->whereIn('business_id', $ids)->delete();
        DB::table('businesses')->whereIn('id', $ids)->delete();
    }

    public function down(): void
    {
        // Deleted rows are not restored.
    }
};
