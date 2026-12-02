<?php

namespace Database\Seeders;

use App\Modules\Community\Database\Seeders\FestivalSeeder;
use App\Modules\Geo\Database\Seeders\GeoSeeder;
use App\Modules\Taxonomy\Database\Seeders\TaxonomySeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Reference data the app needs to run: staff roles, launch geography and categories.
     * Every seeder here is idempotent, so `php artisan db:seed` is safe to re-run.
     */
    public function run(): void
    {
        $this->call([
            RolesSeeder::class,
            GeoSeeder::class,
            TaxonomySeeder::class,
            FestivalSeeder::class,
        ]);
    }
}
