<?php

namespace App\Modules\Hub\Services;

/**
 * FunAsia Radio: only FunAsia's own stations, listed in config/funasia.php (radio.stations).
 * Streams must be https, because browsers block plain-http audio on an https site.
 */
class Radio
{
    /**
     * @return list<array{id: string, name: string, stream: string, logo: string|null, genre: string|null, description: string|null}>
     */
    public function stations(): array
    {
        $list = [];
        foreach ((array) config('funasia.radio.stations', []) as $i => $station) {
            $stream = (string) ($station['stream'] ?? '');
            if (! str_starts_with($stream, 'https://')) {
                continue;
            }
            $list[] = [
                'id' => 'funasia-'.$i,
                'name' => (string) ($station['name'] ?? 'FunAsia Radio'),
                'stream' => $stream,
                'logo' => isset($station['logo']) && is_string($station['logo']) ? $station['logo'] : null,
                'genre' => isset($station['genre']) ? (string) $station['genre'] : null,
                'description' => isset($station['description']) ? (string) $station['description'] : null,
            ];
        }

        return $list;
    }
}
