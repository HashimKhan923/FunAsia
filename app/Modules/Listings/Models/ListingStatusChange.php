<?php

namespace App\Modules\Listings\Models;

use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\RejectionReason;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Audit trail of every status change: who, when, from what, to what, and why.
 *
 * @property ListingStatus|null $from_status
 * @property ListingStatus $to_status
 * @property RejectionReason|null $reason_code
 */
class ListingStatusChange extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['listing_id', 'from_status', 'to_status', 'user_id', 'reason', 'reason_code'];

    protected function casts(): array
    {
        return [
            'from_status' => ListingStatus::class,
            'to_status' => ListingStatus::class,
            'reason_code' => RejectionReason::class,
        ];
    }

    /** @return BelongsTo<Listing, $this> */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }
}
