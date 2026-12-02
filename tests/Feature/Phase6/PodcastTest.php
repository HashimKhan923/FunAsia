<?php

namespace Tests\Feature\Phase6;

use App\Modules\Hub\Models\Podcast;
use App\Modules\Hub\Models\PodcastEpisode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PodcastTest extends TestCase
{
    use RefreshDatabase;

    private function feed(string $title, array $episodes): string
    {
        $items = '';
        foreach ($episodes as $i => $episode) {
            $items .= "<item><title>{$episode}</title><guid>{$title}-{$i}</guid><pubDate>Mon, 2{$i} Nov 2026 10:00:00 +0000</pubDate>"
                ."<enclosure url=\"http://audio.test/{$i}.mp3\" type=\"audio/mpeg\"/><itunes:duration>1:02:03</itunes:duration></item>";
        }

        return '<?xml version="1.0"?><rss xmlns:itunes="http://www.itunes.com/dtds/podcast-1.0.dtd" version="2.0"><channel>'
            ."<title>{$title}</title><itunes:author>Publisher & Co</itunes:author><itunes:image href=\"https://img.test/{$title}.jpg\"/>"
            ."<link>https://example.test</link>{$items}</channel></rss>";
    }

    #[Test]
    public function feeds_are_fetched_and_episodes_play_from_the_publisher(): void
    {
        config(['funasia.podcasts.groups' => [
            'language' => ['label' => 'News in your language', 'feeds' => ['https://feeds.test/urdu']],
            'culture' => ['label' => 'Stories', 'feeds' => ['https://feeds.test/stories']],
        ]]);
        Http::fake([
            'feeds.test/urdu' => Http::response($this->feed('SBS Urdu', ['Headlines', 'Weekly roundup'])),
            'feeds.test/stories' => Http::response($this->feed('Desi Stories', ['A good story', 'Another story'])),
        ]);

        $this->artisan('podcasts:fetch')->assertSuccessful();

        $urdu = Podcast::query()->where('title', 'SBS Urdu')->firstOrFail();
        $this->assertSame(2, $urdu->episodes()->count());
        $episode = $urdu->episodes()->first();
        $this->assertStringStartsWith('https://', $episode->audio_url); // http upgraded for the https site
        $this->assertSame(3723, $episode->duration_seconds);

        $this->assertSame(2, PodcastEpisode::query()->whereHas('podcast', fn ($q) => $q->where('title', 'Desi Stories'))->count());

        $this->get('/podcasts')->assertOk()->assertSee('SBS Urdu')->assertSee('Desi Stories')->assertSee('Headlines');
        $this->get('/podcasts?group=culture')->assertOk()->assertSee('Desi Stories')->assertDontSee('SBS Urdu');
        $this->get(route('hub.podcast', $urdu))->assertOk()->assertSee('Weekly roundup')->assertSee('radio-play', false)->assertSee('audio.test', false);
    }

    #[Test]
    public function a_broken_feed_does_not_stop_the_others_and_removed_feeds_are_hidden(): void
    {
        config(['funasia.podcasts.groups' => ['language' => ['label' => 'x', 'feeds' => ['https://feeds.test/down', 'https://feeds.test/ok']]]]);
        Http::fake([
            'feeds.test/down' => Http::response('nope', 500),
            'feeds.test/ok' => Http::response($this->feed('Working', ['One'])),
        ]);

        $this->artisan('podcasts:fetch')->assertSuccessful();
        $this->assertTrue(Podcast::query()->where('title', 'Working')->exists());

        config(['funasia.podcasts.groups' => ['language' => ['label' => 'x', 'feeds' => []]]]);
        $this->artisan('podcasts:fetch')->assertSuccessful();
        $this->assertTrue(Podcast::query()->where('title', 'Working')->value('is_hidden'));
    }
}
