<?php

namespace App\Modules\Hub\Services;

use App\Modules\Hub\Models\NewsItem;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use SimpleXMLElement;
use Throwable;

/**
 * Pulls headlines from the configured RSS/Atom feeds (config/funasia.php, "news").
 */
class NewsFetcher
{
    /**
     * @return array<string, int|string> feed name => items stored, or an error message
     */
    public function fetchAll(): array
    {
        $results = [];

        foreach (config('funasia.news.feeds') as $category => $feeds) {
            foreach ($feeds as [$source, $url]) {
                try {
                    $results[$source] = $this->fetch((string) $category, $source, $url);
                } catch (Throwable $e) {
                    // One broken feed must not stop the others.
                    Log::warning('News feed failed', ['source' => $source, 'error' => $e->getMessage()]);
                    $results[$source] = 'failed: '.Str::limit($e->getMessage(), 80);
                }
            }
        }

        NewsItem::query()->where('published_at', '<', now()->subDays((int) config('funasia.news.keep_days')))->delete();

        return $results;
    }

    public function fetch(string $category, string $source, string $url): int
    {
        $body = Http::timeout(20)
            ->withHeaders(['User-Agent' => 'FunAsiaNews/1.0 (+https://funasia.net)', 'Accept' => 'application/rss+xml, application/atom+xml, application/xml;q=0.9, */*;q=0.5'])
            ->get($url)
            ->throw()
            ->body();

        // Some feeds carry bare "&" characters, which is invalid XML; escape them first.
        $body = (string) preg_replace('/&(?!(?:[a-zA-Z][a-zA-Z0-9]*|#\d+|#x[0-9a-fA-F]+);)/', '&amp;', $body);

        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($body, SimpleXMLElement::class, LIBXML_NOCDATA | LIBXML_NONET);
        libxml_use_internal_errors($previous);

        if ($xml === false) {
            throw new \RuntimeException('Not a valid feed');
        }

        $items = $xml->channel->item ?? $xml->item ?? null;
        $isAtom = $items === null || count($items) === 0;
        if ($isAtom) {
            $items = $xml->entry;
        }

        $stored = 0;
        foreach ($items ?? [] as $item) {
            $link = $isAtom ? (string) ($item->link['href'] ?? '') : trim((string) $item->link);
            // asXML keeps the text of tags some feeds put inside <title> (e.g. a link).
            $title = $this->clean((string) $item->title->asXML(), 300);

            if ($title === '' || ! Str::startsWith($link, ['https://', 'http://'])) {
                continue;
            }

            $summary = $this->clean((string) ($isAtom ? ($item->summary ?? $item->content) : $item->description), 220);

            NewsItem::query()->updateOrCreate(
                ['url_hash' => sha1($link)],
                [
                    'category' => $category,
                    'source' => $source,
                    'title' => $title,
                    'url' => Str::limit($link, 700, ''),
                    'summary' => $summary !== '' ? $summary : null,
                    'image_url' => $this->image($item),
                    'published_at' => $this->date($isAtom ? (string) ($item->published ?? $item->updated) : (string) $item->pubDate),
                ],
            );
            $stored++;
        }

        return $stored;
    }

    private function clean(string $text, int $limit): string
    {
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        return Str::limit($text, $limit);
    }

    private function date(string $value): CarbonInterface
    {
        try {
            $date = $value !== '' ? Carbon::parse($value) : now();
        } catch (Throwable) {
            $date = now();
        }

        // Store in the app's time zone (UTC): "02:40 +06:00" must be saved as 20:40 the day before.
        $date = $date->setTimezone(config('app.timezone'));

        // Feeds sometimes carry future dates; never let one sit at the top for days.
        return $date->isFuture() ? now() : $date;
    }

    /** Image from media:content, media:thumbnail, an image enclosure, or the first <img> in the description. */
    private function image(SimpleXMLElement $item): ?string
    {
        $media = $item->children('http://search.yahoo.com/mrss/');
        $candidates = [
            (string) ($media->content[0]?->attributes()->url ?? ''),
            (string) ($media->thumbnail[0]?->attributes()->url ?? ''),
        ];

        foreach ($item->enclosure ?? [] as $enclosure) {
            if (str_starts_with((string) $enclosure['type'], 'image/')) {
                $candidates[] = (string) $enclosure['url'];
            }
        }

        if (preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', (string) $item->description, $m) === 1) {
            $candidates[] = html_entity_decode($m[1]);
        }

        foreach ($candidates as $url) {
            if (Str::startsWith($url, 'https://')) {
                return Str::limit($url, 700, '');
            }
        }

        return null;
    }
}
