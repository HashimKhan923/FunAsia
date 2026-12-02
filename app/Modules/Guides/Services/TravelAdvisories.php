<?php

namespace App\Modules\Guides\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Official travel advice for every country, from both governments, free and keyless: the
 * US State Department (levels 1–4) and Global Affairs Canada (open data, Open Government
 * Licence – Canada). Refreshed every six hours by guides:advisories; pages only read the
 * saved copy, because the Canadian server can take a minute to answer.
 */
class TravelAdvisories
{
    public const US_SOURCE = 'https://cadataapi.state.gov/api/TravelAdvisories';

    public const CA_SOURCE = 'https://data.international.gc.ca/travel-voyage/index-alpha-eng.json';

    /** Canada's four advisory levels, from mildest. */
    public const CA_LEVELS = [
        0 => 'Take normal security precautions',
        1 => 'Exercise a high degree of caution',
        2 => 'Avoid non-essential travel',
        3 => 'Avoid all travel',
    ];

    /** Shown before anyone searches: popular destinations from the US and Canada. */
    public const POPULAR = ['Mexico', 'United Kingdom', 'France', 'Italy', 'Japan', 'Dominican Republic', 'Spain', 'Germany', 'Jamaica', 'Costa Rica'];

    /**
     * Every country either government covers, alphabetically, with both advisories when known.
     *
     * @return list<array{name: string, key: string, us: array{level: int, label: string, url: string}|null, ca: array{level: int, label: string, url: string}|null}>
     */
    public function all(): array
    {
        /** @var array<string, array{name: string, level: int, label: string, url: string}> $us */
        $us = Cache::get('guides.advisories.us', []);
        /** @var array<string, array{name: string, level: int, label: string, url: string}> $ca */
        $ca = Cache::get('guides.advisories.ca', []);

        $rows = [];
        foreach (array_unique([...array_keys($us), ...array_keys($ca)]) as $key) {
            $name = $ca[$key]['name'] ?? $us[$key]['name'];
            $rows[] = [
                'name' => $name,
                'key' => $key,
                'us' => isset($us[$key]) ? ['level' => $us[$key]['level'], 'label' => $us[$key]['label'], 'url' => $us[$key]['url']] : null,
                'ca' => isset($ca[$key]) ? ['level' => $ca[$key]['level'], 'label' => $ca[$key]['label'], 'url' => $ca[$key]['url']] : null,
            ];
        }
        usort($rows, fn ($a, $b) => strcmp($a['name'], $b['name']));

        return $rows;
    }

    /** "Côte d'Ivoire" and "Cote D'Ivoire" both become "cote-divoire". */
    public static function key(string $name): string
    {
        return Str::slug(str_replace(["'", '’'], '', Str::ascii($name)));
    }

    /**
     * Fetch both sources and save them (scheduled every six hours). A source that fails keeps
     * its last good copy.
     *
     * @return array{us: bool, ca: bool}
     */
    public function refresh(): array
    {
        $result = [];
        foreach (['us' => fn () => $this->fetchUs(), 'ca' => fn () => $this->fetchCa()] as $which => $fetch) {
            try {
                $data = $fetch();
                if ($data !== []) {
                    Cache::forever("guides.advisories.{$which}", $data);
                }
                $result[$which] = $data !== [];
            } catch (Throwable) {
                $result[$which] = false;
            }
        }

        return $result;
    }

    /** @return array<string, array{name: string, level: int, label: string, url: string}> */
    private function fetchUs(): array
    {
        $items = Http::timeout(60)->acceptJson()->get(self::US_SOURCE)->throw()->json();
        $out = [];
        foreach (is_array($items) ? $items : [] as $item) {
            // "Mexico - Level 2: Exercise Increased Caution"
            if (! preg_match('/^(.+?) - Level (\d): ([^<]+)$/', trim((string) ($item['Title'] ?? '')), $m)) {
                continue;
            }
            $out[self::key($m[1])] = ['name' => trim($m[1]), 'level' => (int) $m[2], 'label' => trim($m[3]), 'url' => (string) ($item['Link'] ?? 'https://travel.state.gov')];
        }

        return $out;
    }

    /** @return array<string, array{name: string, level: int, label: string, url: string}> */
    private function fetchCa(): array
    {
        // The file has a few non-UTF-8 bytes in French names, which plain json() rejects.
        $body = Http::timeout(120)->acceptJson()->get(self::CA_SOURCE)->throw()->body();
        $data = json_decode($body, true, 512, JSON_INVALID_UTF8_SUBSTITUTE)['data'] ?? null;
        $out = [];
        // "data" is keyed by country; each entry carries its names.
        foreach (is_array($data) ? array_values($data) : [] as $item) {
            $name = (string) ($item['eng']['name'] ?? $item['country-eng'] ?? '');
            if ($name === '') {
                continue;
            }
            $level = (int) ($item['advisory-state'] ?? 0);
            $out[self::key($name)] = [
                'name' => $name,
                'level' => $level,
                'label' => self::CA_LEVELS[$level] ?? self::CA_LEVELS[0],
                'url' => 'https://travel.gc.ca/destinations/'.($item['eng']['url-slug'] ?? ''),
            ];
        }

        return $out;
    }
}
