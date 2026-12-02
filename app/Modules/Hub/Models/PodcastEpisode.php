<?php

namespace App\Modules\Hub\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property CarbonInterface $published_at
 */
class PodcastEpisode extends Model
{
    protected $fillable = ['podcast_id', 'guid_hash', 'title', 'summary', 'audio_url', 'duration_seconds', 'image_url', 'published_at'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    /** @return BelongsTo<Podcast, $this> */
    public function podcast(): BelongsTo
    {
        return $this->belongsTo(Podcast::class);
    }

    public function durationLabel(): ?string
    {
        $s = $this->duration_seconds;
        if (! $s) {
            return null;
        }

        return $s >= 3600 ? sprintf('%d h %02d min', intdiv($s, 3600), intdiv($s % 3600, 60)) : sprintf('%d min', max(1, intdiv($s, 60)));
    }

    /**
     * What the site-wide player needs: <button x-on:click="$dispatch('radio-play', ...)">.
     *
     * @return array{kind: string, name: string, subtitle: string, stream: string, logo: string|null}
     */
    public function playerPayload(): array
    {
        return [
            'kind' => 'episode',
            'name' => $this->title,
            'subtitle' => $this->podcast->title,
            'stream' => $this->audio_url,
            'logo' => $this->image_url ?? $this->podcast->image_url,
        ];
    }
}
