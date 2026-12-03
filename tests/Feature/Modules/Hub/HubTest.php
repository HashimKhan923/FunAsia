<?php

namespace Tests\Feature\Modules\Hub;

use App\Modules\Hub\Models\NewsItem;
use App\Modules\Hub\Services\NewsFetcher;
use App\Modules\Hub\Services\Radio;
use App\Modules\Hub\Services\Rates;
use App\Modules\Hub\Services\Weather;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class HubTest extends TestCase
{
    use RefreshDatabase;

    private function rss(string $items): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?><rss version="2.0" xmlns:media="http://search.yahoo.com/mrss/"><channel><title>Feed</title>'.$items.'</channel></rss>';
    }

    #[Test]
    public function news_feeds_are_parsed_robustly(): void
    {
        config(['funasia.news.feeds' => [
            'top' => [['Dawn', 'https://feeds.test/dawn']],
            'world' => [['Daily Star', 'https://feeds.test/star']],
            'sports' => [['Broken', 'https://feeds.test/broken']],
        ]]);

        Http::fake([
            'feeds.test/dawn' => Http::response($this->rss(
                '<item><title>Rain & floods in Karachi</title><link>https://dawn.test/1</link><description><![CDATA[<p>Heavy <b>rain</b> fell.</p>]]></description><pubDate>'.now()->subHour()->toRssString().'</pubDate><media:content url="https://img.test/1.jpg" medium="image"/></item>'
                .'<item><title>Old story</title><link>https://dawn.test/old</link><pubDate>'.now()->subDays(30)->toRssString().'</pubDate></item>'
            )),
            // A link inside <title>, as The Daily Star publishes it.
            'feeds.test/star' => Http::response($this->rss('<item><title><a href="/x">Dhaka metro opens</a></title><link>https://star.test/2</link><pubDate>'.now()->toRssString().'</pubDate></item>')),
            'feeds.test/broken' => Http::response('<html>Service unavailable</html>', 503),
        ]);

        $results = app(NewsFetcher::class)->fetchAll();

        $this->assertSame(2, $results['Dawn']);
        $this->assertSame(1, $results['Daily Star']);
        $this->assertStringStartsWith('failed', (string) $results['Broken']);

        $karachi = NewsItem::query()->where('url', 'https://dawn.test/1')->sole();
        $this->assertSame('Rain & floods in Karachi', $karachi->title);
        $this->assertSame('Heavy rain fell.', $karachi->summary);
        $this->assertSame('https://img.test/1.jpg', $karachi->image_url);
        $this->assertSame('Dhaka metro opens', NewsItem::query()->where('category', 'world')->value('title'));
        $this->assertFalse(NewsItem::query()->where('title', 'Old story')->exists()); // pruned after 14 days
    }

    #[Test]
    public function the_news_page_lists_headlines_by_topic(): void
    {
        NewsItem::query()->create(['category' => 'sports', 'source' => 'ESPN', 'title' => 'Leafs win in overtime', 'url' => 'https://espn.test/1', 'url_hash' => sha1('a'), 'published_at' => now()]);
        NewsItem::query()->create(['category' => 'canada', 'source' => 'Global News', 'title' => 'Brampton transit expands', 'url' => 'https://gn.test/1', 'url_hash' => sha1('b'), 'published_at' => now()]);

        $this->get('/news')->assertOk()->assertSee('Leafs win in overtime')->assertSee('Brampton transit expands');
        $this->get('/news/sports')->assertOk()->assertSee('Leafs win in overtime')->assertDontSee('Brampton transit expands');
        $this->get('/news/cricket')->assertNotFound(); // the old community sections are gone
        $this->get('/news/mars')->assertNotFound();
    }

    #[Test]
    public function rates_are_general_and_shown_against_the_us_or_canadian_dollar(): void
    {
        Http::fake(['*' => Http::response(['date' => '2026-11-24', 'usd' => ['cad' => 1.4, 'eur' => 0.92, 'gbp' => 0.79, 'mxn' => 18.1, 'jpy' => 151.2, 'cny' => 7.1, 'inr' => 92.87, 'xau' => 1 / 3110.34768]])]);

        $rates = app(Rates::class)->for('USD');

        $this->assertSame(['CAD', 'EUR', 'GBP', 'MXN', 'JPY', 'CNY'], array_keys($rates['rates'] ?? []));
        $this->assertArrayNotHasKey('INR', $rates['rates'] ?? []);
        $this->assertEqualsWithDelta(3110.35, $rates['gold_per_ounce'] ?? 0, 0.01);
        $this->assertEqualsWithDelta(100.0, $rates['gold_per_gram'] ?? 0, 0.01); // $3,110.35/oz ÷ 31.1035 g

        $this->get('/money')->assertOk()->assertSee('1.400')->assertDontSee('PKR')->assertDontSee('INR');
    }

    #[Test]
    public function the_rates_line_is_tiny_and_only_uses_saved_rates(): void
    {
        Http::fake(); // a page must never fetch rates itself
        $this->get('/news')->assertOk()->assertDontSee('aria-label="Exchange rates"', false);

        Cache::put('hub.rates.usd', ['base' => 'USD', 'date' => '2026-11-24', 'rates' => ['CAD' => 1.4, 'EUR' => 0.92], 'gold_per_ounce' => 3110.35, 'gold_per_gram' => 100.0], 3600);
        $this->get('/news')->assertOk()->assertSee('aria-label="Exchange rates"', false)->assertSee('1 USD =')->assertSee('CAD 1.400')->assertSee('Gold 3,110/oz');
        Http::assertNothingSent();
    }

    #[Test]
    public function weather_covers_both_countries_and_survives_outages(): void
    {
        Http::fake([
            'api.weather.gov/points/*' => Http::response(['properties' => ['forecast' => 'https://api.weather.gov/gridpoints/FWD/1,1/forecast']]),
            'api.weather.gc.ca/*' => Http::response('down', 503),
            'api.weather.gov/gridpoints/*' => Http::response(['properties' => ['periods' => [
                ['name' => 'Tonight', 'temperature' => 48, 'temperatureUnit' => 'F', 'shortForecast' => 'Clear', 'icon' => 'https://api.weather.gov/icons/x', 'isDaytime' => false],
            ]]]),
        ]);

        $forecast = app(Weather::class)->forecast(33.0198, -96.6989, 'US');
        $this->assertSame('Tonight', $forecast[0]['name']);
        $this->assertSame(48, $forecast[0]['temperature']);
        $this->assertNull(app(Weather::class)->forecast(43.65, -79.38, 'CA'));
    }

    #[Test]
    public function radio_plays_only_funasias_own_https_stations(): void
    {
        config(['funasia.radio.stations' => []]);
        $this->get('/radio')->assertOk()->assertSee('FunAsia Radio is coming soon');

        config(['funasia.radio.stations' => [
            ['name' => 'FunAsia Hits', 'stream' => 'https://stream.funasia.test/hits', 'genre' => 'Top 40'],
            ['name' => 'Plain HTTP FM', 'stream' => 'http://stream.funasia.test/b'],
        ]]);
        Http::fake();

        $this->assertSame(['FunAsia Hits'], array_column(app(Radio::class)->stations(), 'name'));
        $this->get('/radio')->assertOk()->assertSee('FunAsia Hits')->assertSee('Top 40')
            ->assertDontSee('Plain HTTP FM')->assertDontSee('coming soon');
        Http::assertNothingSent(); // no outside radio directories
    }
}
