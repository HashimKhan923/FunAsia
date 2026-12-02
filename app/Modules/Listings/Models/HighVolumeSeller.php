<?php

namespace App\Modules\Listings\Models;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property CarbonInterface $flagged_at
 * @property CarbonInterface|null $verified_at
 */
class HighVolumeSeller extends Model
{
    protected $fillable = ['user_id', 'new_items_sold', 'flagged_at', 'verified_at', 'verified_by', 'note'];

    protected function casts(): array
    {
        return ['flagged_at' => 'datetime', 'verified_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Flagged and not yet verified: may not post new goods. */
    public static function mustVerify(int $userId): bool
    {
        return self::query()->where('user_id', $userId)->whereNull('verified_at')->exists();
    }
}
