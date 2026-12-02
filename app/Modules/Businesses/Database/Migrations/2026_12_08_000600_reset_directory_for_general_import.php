<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The directory used to be filled from OpenStreetMap with South Asian places only (by cuisine
 * and name). FunAsia is now general for North America, so the imported places are cleared and
 * `php artisan businesses:import-osm` refills it with every local business. Places an owner
 * has claimed or added stay.
 */
return new class extends Migration
{
    public function up(): void
    {
        do {
            $ids = DB::table('businesses')
                ->whereIn('source', ['osm', 'overture'])
                ->whereNull('owner_id')
                ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('business_claims')->whereColumn('business_claims.business_id', 'businesses.id'))
                ->limit(1000)
                ->pluck('id');
            DB::table('businesses')->whereIn('id', $ids)->delete();
        } while ($ids->isNotEmpty());
    }

    public function down(): void
    {
        // Re-run the importer instead.
    }
};
