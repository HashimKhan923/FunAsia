<?php

namespace App\Modules\Businesses\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property CarbonInterface|null $unlocked_at
 * @property CarbonInterface|null $spam_reported_at
 * @property CarbonInterface|null $spam_resolved_at
 */
class LeadUnlock extends Model
{
    protected $fillable = [
        'quote_request_id', 'business_id', 'user_id', 'price_cents', 'currency', 'paid_with',
        'unlocked_at', 'spam_reported_at', 'spam_note', 'spam_resolved_at', 'refunded',
    ];

    protected function casts(): array
    {
        return ['unlocked_at' => 'datetime', 'spam_reported_at' => 'datetime', 'spam_resolved_at' => 'datetime', 'refunded' => 'boolean'];
    }

    /** @return BelongsTo<QuoteRequest, $this> */
    public function quoteRequest(): BelongsTo
    {
        return $this->belongsTo(QuoteRequest::class);
    }

    /** @return BelongsTo<Business, $this> */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
