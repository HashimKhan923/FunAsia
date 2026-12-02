<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** No religious content (2026-11-30): places of worship leave the directory, and the faith field goes. */
return new class extends Migration
{
    public function up(): void
    {
        $ids = DB::table('businesses')->where('category', 'worship')->pluck('id');
        DB::table('business_claims')->whereIn('business_id', $ids)->delete();
        DB::table('businesses')->whereIn('id', $ids)->delete();

        if (Schema::hasColumn('businesses', 'faith')) {
            Schema::table('businesses', function (Blueprint $table) {
                $table->dropColumn('faith');
            });
        }
    }

    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->string('faith', 20)->nullable()->after('category');
        });
    }
};
