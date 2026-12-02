<?php

namespace App\Modules\Hub\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property CarbonInterface|null $last_fetched_at
 * @property CarbonInterface|null $latest_episode_at
 */
class Podcast extends Model
{
    protected $fillable = [
        'feed_url', 'feed_hash', 'slug', 'group', 'title', 'author', 'description', 'image_url', 'link',
        'language', 'position', 'is_hidden', 'last_fetched_at', 'latest_episode_at',
    ];

    protected function casts(): array
    {
        return ['is_hidden' => 'boolean', 'last_fetched_at' => 'datetime', 'latest_episode_at' => 'datetime'];
    }

    /** @return HasMany<PodcastEpisode, $this> */
    public function episodes(): HasMany
    {
        return $this->hasMany(PodcastEpisode::class)->orderByDesc('published_at');
    }

    /** @param Builder<Podcast> $query */
    public function scopeVisible(Builder $query): void
    {
        $query->where('is_hidden', false)->whereNotNull('latest_episode_at');
    }
}
