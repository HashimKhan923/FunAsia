<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Listings can be anywhere in the US or Canada. The city is now required and the
 * metro hub optional; the country is stored for country-wide browsing (/us, /ca).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->char('country_code', 2)->default('US')->after('currency');
            $table->foreignId('metro_id')->nullable()->change();
            $table->index(['country_code', 'status', 'published_at']);
        });

        DB::statement("UPDATE listings SET country_code = CASE currency WHEN 'CAD' THEN 'CA' ELSE 'US' END");
    }

    public function down(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->dropIndex(['country_code', 'status', 'published_at']);
            $table->dropColumn('country_code');
        });
    }
};
