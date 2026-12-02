<?php

namespace App\Modules\Billing\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property CarbonInterface $expires_at
 */
class Credit extends Model
{
    protected $fillable = ['user_id', 'product', 'remaining', 'source', 'purchase_id', 'expires_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'remaining' => 'integer'];
    }

    /** @param Builder<Credit> $query */
    public function scopeUsable(Builder $query): void
    {
        $query->where('remaining', '>', 0)->where('expires_at', '>', now());
    }
}
