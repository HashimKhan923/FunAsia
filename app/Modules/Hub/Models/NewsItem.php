<?php

namespace App\Modules\Hub\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * @property CarbonInterface|null $published_at
 */
class NewsItem extends Model
{
    public const CATEGORIES = [
        'top' => 'Top stories',
        'canada' => 'Canada',
        'world' => 'World',
        'business' => 'Business',
        'technology' => 'Technology',
        'health' => 'Health',
        'sports' => 'Sports',
        'entertainment' => 'Entertainment',
    ];

    protected $fillable = ['category', 'source', 'title', 'url', 'url_hash', 'summary', 'image_url', 'published_at'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }
}
