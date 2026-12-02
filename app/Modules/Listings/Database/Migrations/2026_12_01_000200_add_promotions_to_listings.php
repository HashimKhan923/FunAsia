<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Paid boosts (master plan, section 10): bump to top, highlight, 7-day feature. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->timestamp('bumped_at')->nullable()->after('published_at');
            $table->timestamp('highlighted_until')->nullable()->after('bumped_at');
            $table->timestamp('featured_until')->nullable()->index()->after('highlighted_until');
        });
    }

    public function down(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->dropIndex(['featured_until']);
            $table->dropColumn(['bumped_at', 'highlighted_until', 'featured_until']);
        });
    }
};
