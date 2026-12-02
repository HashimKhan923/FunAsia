<?php

namespace App\Modules\Listings\Models;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

/**
 * @property array<string, string>|null $params
 * @property CarbonInterface|null $last_sent_at
 * @property CarbonInterface|null $checked_until
 * @property CarbonInterface|null $paused_at
 */
class SavedSearch extends Model
{
    /** Members can keep this many alerts. */
    public const LIMIT = 10;

    protected $fillable = ['user_id', 'label', 'scope', 'category_path', 'params', 'latitude', 'longitude', 'radius_miles', 'last_sent_at', 'checked_until', 'paused_at'];

    protected function casts(): array
    {
        return [
            'params' => 'array',
            'latitude' => 'float',
            'longitude' => 'float',
            'last_sent_at' => 'datetime',
            'checked_until' => 'datetime',
            'paused_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The browse page this alert watches. */
    public function url(): string
    {
        $base = $this->category_path
            ? route('listings.category', [$this->scope, ...explode('/', $this->category_path)])
            : route('listings.browse', $this->scope);

        return $base.($this->params ? '?'.http_build_query($this->params) : '');
    }

    /** One-click unsubscribe from the email, no login needed. */
    public function unsubscribeUrl(): string
    {
        return URL::signedRoute('alerts.unsubscribe', ['savedSearch' => $this->id]);
    }
}
