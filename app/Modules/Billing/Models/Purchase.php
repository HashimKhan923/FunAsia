<?php

namespace App\Modules\Billing\Models;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Number;

/**
 * @property CarbonInterface|null $paid_at
 * @property CarbonInterface|null $applied_at
 * @property CarbonInterface|null $renews_at
 * @property CarbonInterface|null $canceled_at
 * @property CarbonInterface|null $refunded_at
 * @property string|null $refund_reason
 * @property int|null $refunded_by
 */
class Purchase extends Model
{
    public const PENDING = 'pending';

    public const PAID = 'paid';

    public const CANCELED = 'canceled';

    public const FAILED = 'failed';

    /** Paid back by staff (see RefundPurchase); not counted as revenue. */
    public const REFUNDED = 'refunded';

    protected $fillable = [
        'user_id', 'kind', 'product', 'subject_type', 'subject_id', 'subject_label', 'amount_cents', 'currency',
        'status', 'provider', 'checkout_ref', 'subscription_ref', 'paid_at', 'applied_at', 'renews_at', 'canceled_at', 'guarantee_checked_at',
    ];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime', 'applied_at' => 'datetime', 'renews_at' => 'datetime', 'canceled_at' => 'datetime', 'guarantee_checked_at' => 'datetime', 'refunded_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Kinds: boost (one ad), pack (credits), posting (a professional post's fee), plan (business,
     * monthly), membership (FunAsia Plus), pro (Recruiter, Landlord or Dealer pack).
     */
    public const KIND_GROUPS = ['boost' => 'boosts', 'pack' => 'packs', 'posting' => 'posting', 'plan' => 'plans', 'membership' => 'plus', 'pro' => 'pro', 'lead' => 'leads', 'ticket' => 'tickets'];

    /** A subscription (business plan, FunAsia Plus or a pro pack): renews until cancelled. */
    public function isPlan(): bool
    {
        return in_array($this->kind, ['plan', 'membership', 'pro'], true);
    }

    /** @return array<string, mixed> */
    public function product(): array
    {
        return (array) config('funasia.billing.'.(self::KIND_GROUPS[$this->kind] ?? 'boosts').'.'.$this->product, []);
    }

    /** 'month' or 'year' for subscriptions. */
    public function interval(): string
    {
        return (string) ($this->product()['interval'] ?? 'month');
    }

    public function label(): string
    {
        if ($this->kind === 'lead') {
            return __('Customer lead');
        }
        if ($this->kind === 'radio') {
            return __('Radio ad');
        }
        if ($this->kind === 'ticket') {
            return __('Event tickets');
        }

        return __($this->product()['label'] ?? ucfirst($this->product));
    }

    public function amount(): string
    {
        $text = (string) Number::currency($this->amount_cents / 100, in: $this->currency);

        return match (true) {
            ! $this->isPlan() => $text,
            $this->interval() === 'year' => __(':amount a year', ['amount' => $text]),
            default => __(':amount a month', ['amount' => $text]),
        };
    }
}
