<?php

namespace App\Modules\Hub\Services;

use App\Modules\Hub\Models\Podcast;
use App\Modules\Hub\Models\PodcastEpisode;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use SimpleXMLElement;
use Throwable;

/**
 * Reads the podcast RSS feeds in config('funasia.podcasts') and keeps the newest
 * episodes of each. Audio is never copied: the player streams from the publisher.
 */
class PodcastFetcher
{
    private const ITUNES = 'http://www.itunes.com/dtds/podcast-1.0.dtd';

    /** @return array<string, int|string> feed url => episodes stored, or the error */
    public function fetchAll(): array
    {
        $results = [];
        foreach (config('funasia.podcasts.groups') as $group => $definition) {
            foreach (array_values($definition['feeds']) as $position => $url) {
                try {
                    $results[$url] = $this->fetch($group, $url, $position);
                } catch (Throwable $e) {
                    Log::warning('Podcast feed failed', ['url' => $url, 'error' => $e->getMessage()]);
                    $results[$url] = $e->getMessage();
                }
            }
        }

        // Feeds removed from the config disappear from the site.
        $configured = [];
        foreach (config('funasia.podcasts.groups') as $definition) {
            foreach ($definition['feeds'] as $url) {
                $configured[] = hash('sha256', $url);
            }
        }
        Podcast::query()->whereNotIn('feed_hash', $configured)->update(['is_hidden' => true]);

        return $results;
    }

    public function fetch(string $group, string $url, int $position = 0): int
    {
        $body = Http::timeout(25)->withUserAgent('FunAsia.net podcast reader')->get($url)->throw()->body();
        $body = (string) preg_replace('/&(?!(?:[a-zA-Z][a-zA-Z0-9]*|#\d+|#x[0-9a-fA-F]+);)/', '&amp;', $body);
        $xml = simplexml_load_string($body, SimpleXMLElement::class, LIBXML_NOCDATA | LIBXML_NONET);
        if ($xml === false || ! isset($xml->channel)) {
            throw new \RuntimeException('Not an RSS feed');
        }

        $channel = $xml->channel;
        $itunes = $channel->children(self::ITUNES);
        $title = $this->clean((string) $channel->title, 200) ?: 'Podcast';
        $hash = hash('sha256', $url);

        $podcast = Podcast::query()->firstOrNew(['feed_hash' => $hash]);
        $podcast->fill([
            'feed_url' => $url,
            'group' => $group,
            'position' => $position,
            'title' => $title,
            'author' => $this->clean((string) ($itunes->author ?? ''), 200) ?: null,
            'description' => $this->clean((string) ($channel->description ?? ''), 1000) ?: null,
            'image_url' => $this->https((string) ($itunes->image?->attributes()->href ?? '')) ?? $this->https((string) ($channel->image->url ?? '')),
            'link' => $this->https((string) ($channel->link ?? '')),
            'language' => Str::limit(strtolower((string) ($channel->language ?? '')), 12, '') ?: null,
            'last_fetched_at' => now(),
            'is_hidden' => false,
        ]);
        if (! $podcast->exists) {
            $podcast->slug = $this->uniqueSlug($title);
        }
        $podcast->save();

        $keep = (int) config('funasia.podcasts.keep_episodes', 30);
        $stored = 0;

        foreach ($channel->item as $item) {
            if ($stored >= $keep) {
                break;
            }
            $audio = $this->https((string) ($item->enclosure?->attributes()->url ?? ''));
            $episodeTitle = $this->clean((string) $item->title, 300);
            if ($audio === null || $episodeTitle === '') {
                continue;
            }

            $itemItunes = $item->children(self::ITUNES);
            PodcastEpisode::query()->updateOrCreate(
                ['podcast_id' => $podcast->id, 'guid_hash' => hash('sha256', (string) ($item->guid ?? '') ?: $audio)],
                [
                    'title' => $episodeTitle,
                    'summary' => $this->clean((string) ($itemItunes->summary ?? '') ?: (string) ($item->description ?? ''), 600) ?: null,
                    'audio_url' => $audio,
                    'duration_seconds' => $this->duration((string) ($itemItunes->duration ?? '')),
                    'image_url' => $this->https((string) ($itemItunes->image?->attributes()->href ?? '')),
                    'published_at' => $this->date((string) ($item->pubDate ?? '')),
                ],
            );
            $stored++;
        }

        // Keep only the newest episodes.
        $keepIds = $podcast->episodes()->limit($keep)->pluck('id');
        PodcastEpisode::query()->where('podcast_id', $podcast->id)->whereNotIn('id', $keepIds)->delete();
        $podcast->update(['latest_episode_at' => $podcast->episodes()->value('published_at')]);

        return $stored;
    }

    /** Browsers block http audio on an https page; most hosts serve https too. */
    private function https(string $url): ?string
    {
        $url = trim($url);
        if ($url === '' || ! Str::startsWith($url, ['http://', 'https://'])) {
            return null;
        }

        return Str::limit(Str::replaceStart('http://', 'https://', $url), 1500, '');
    }

    private function duration(string $value): ?int
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        if (ctype_digit($value)) {
            return (int) $value;
        }
        $parts = array_map('intval', explode(':', $value));
        $seconds = 0;
        foreach ($parts as $part) {
            $seconds = $seconds * 60 + $part;
        }

        return $seconds ?: null;
    }

    private function date(string $value): CarbonInterface
    {
        try {
            $date = $value !== '' ? Carbon::parse($value)->setTimezone(config('app.timezone')) : now();
        } catch (Throwable) {
            $date = now();
        }

        return $date->isFuture() ? now() : $date;
    }

    private function clean(string $text, int $limit): string
    {
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return Str::limit(trim((string) preg_replace('/\s+/u', ' ', $text)), $limit);
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::limit(Str::slug($title), 100, '') ?: 'podcast';
        $slug = $base;
        for ($i = 2; Podcast::query()->where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
