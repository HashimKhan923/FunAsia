<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * General North America, no religious content (2026-11-30): three subcategories get
 * general names and URLs. Ads keep their category (same ids).
 */
return new class extends Migration
{
    private const CHANGES = [
        // old path => [new slug, new path, new name]
        'services/tiffin-catering' => ['catering-meal-prep', 'services/catering-meal-prep', 'Catering & meal prep'],
        'services/beauty-henna' => ['beauty-wellness', 'services/beauty-wellness', 'Beauty & wellness'],
        'events/community-religious' => ['community-cultural', 'events/community-cultural', 'Community & cultural'],
    ];

    public function up(): void
    {
        foreach (self::CHANGES as $old => [$slug, $path, $name]) {
            DB::table('categories')->where('path', $old)->update(['slug' => $slug, 'path' => $path, 'name' => $name]);
        }
    }

    public function down(): void
    {
        foreach (self::CHANGES as $old => [, $path]) {
            DB::table('categories')->where('path', $path)->update(['slug' => basename($old), 'path' => $old]);
        }
    }
};
