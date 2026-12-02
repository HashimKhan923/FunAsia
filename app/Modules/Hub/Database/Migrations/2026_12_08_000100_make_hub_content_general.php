<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The site is now a general North America portal (2026-11-30): drop news stored under the
 * old country sections and the old podcasts. The fetch jobs refill from the new feeds.
 */
return new class extends Migration
{
    public function up(): void
    {
        $sections = ['top', 'canada', 'world', 'business', 'technology', 'health', 'sports', 'entertainment'];
        DB::table('news_items')->whereNotIn('category', $sections)->delete();

        $groups = ['news', 'money', 'ideas', 'culture'];
        $old = DB::table('podcasts')->whereNotIn('group', $groups)->pluck('id');
        DB::table('podcast_episodes')->whereIn('podcast_id', $old)->delete();
        DB::table('podcasts')->whereIn('id', $old)->delete();
    }

    public function down(): void
    {
        // Content removal cannot be undone; the old feeds were removed from config.
    }
};
