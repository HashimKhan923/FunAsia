<?php

namespace Database\Seeders;

use App\Modules\Sponsors\Models\Placement;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Placeholder home page ads until real advertisers book: FunAsia's own "house ads"
 * (advertise with us, post free, Plus, list your business…). They are ordinary placements,
 * so staff edit, pause or delete them in /admin → Placements.
 *
 *   php artisan db:seed --class=DemoAdsSeeder
 */
class DemoAdsSeeder extends Seeder
{
    public function run(): void
    {
        $ads = [
            // [slot, image, headline, body, link, weight]
            ['home_banner', 'banner-advertise', 'Advertise on FunAsia', 'Banner ads on the home page and across the site.', route('billing.pricing'), 3],
            ['home_banner', 'banner-plus', 'FunAsia Plus', '25 live ads and 3 free bumps every month.', route('billing.plus'), 2],
            ['home_banner', 'banner-post', 'Post an ad free', 'Sell it, rent it, hire for it.', route('listings.create'), 2],
            ['home_middle', 'tile-tickets', 'Sell tickets for your event', 'QR tickets, money straight to your bank.', route('tickets.organiser'), 1],
            ['home_middle', 'tile-quotes', 'Get quotes from local pros', 'Describe the job once, up to 3 replies.', route('quotes.create'), 1],
            ['home_middle', 'tile-homes', 'Find your next home', 'Rooms, apartments and houses near you.', route('listings.category', ['us', 'housing']), 1],
            ['home_bottom', 'banner-business', 'List your business free', 'Get found by customers near you.', route('businesses.create'), 2],
            ['home_bottom', 'banner-jobs', 'Get job alerts', 'Save a search and hear about new jobs first.', route('listings.category', ['us', 'jobs']), 1],
        ];

        foreach ($ads as [$slot, $image, $headline, $body, $url, $weight]) {
            $path = "placements/house/{$image}.jpg";
            if (! Storage::disk('public')->exists($path)) {
                Storage::disk('public')->put($path, (string) file_get_contents(database_path("seeders/assets/ads/{$image}.jpg")));
            }

            Placement::query()->updateOrCreate(['slot' => $slot, 'headline' => $headline], [
                'kind' => 'ad',
                'advertiser' => 'FunAsia',
                'body' => $body,
                'image_path' => $path,
                'cta_label' => null,
                'url' => $url,
                'starts_on' => now()->toDateString(),
                'weight' => $weight,
                'is_active' => true,
            ]);
        }
    }
}
