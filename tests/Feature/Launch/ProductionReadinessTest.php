<?php

namespace Tests\Feature\Launch;

use App\Modules\Businesses\Enums\BusinessCategory;
use App\Modules\Businesses\Models\Business;
use App\Modules\Geo\Models\City;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ProductionReadinessTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function pages_send_security_headers(): void
    {
        $this->get('/')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    #[Test]
    public function the_sitemap_lists_hubs_guides_and_businesses(): void
    {
        $plano = City::query()->where('slug', 'plano')->firstOrFail();
        $business = Business::query()->create([
            'name' => 'Karachi Grill', 'slug' => 'karachi-grill', 'category' => BusinessCategory::Restaurant,
            'city_id' => $plano->id, 'metro_id' => $plano->metro_id, 'country_code' => 'US',
            'latitude' => (float) $plano->latitude, 'longitude' => (float) $plano->longitude, 'source' => 'owner',
        ]);

        $this->get('/sitemap.xml')->assertOk()
            ->assertHeader('Content-Type', 'application/xml')
            ->assertSee('<loc>'.route('listings.browse', 'dallas').'</loc>', false)
            ->assertSee(route('guides.campus', 'ut-dallas'), false)
            ->assertSee($business->url(), false)
            ->assertSee(route('legal.privacy'), false);
    }

    #[Test]
    public function private_areas_are_kept_out_of_search_engines(): void
    {
        $robots = (string) file_get_contents(public_path('robots.txt'));
        foreach (['/admin', '/settings', '/inbox', '/billing'] as $path) {
            $this->assertStringContainsString("Disallow: {$path}", $robots);
        }
    }
}
