<?php

namespace App\Modules\Radio\Models;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Number;

/**
 * A voice ad. Lifecycle: review → (changes → review) → approved, waiting for payment →
 * booked (paid) → on air between its dates → finished. Staff may reject or stop it.
 *
 * @property CarbonInterface $starts_on
 * @property CarbonInterface $ends_on
 * @property CarbonInterface|null $approved_at
 * @property CarbonInterface|null $paid_at
 * @property int|string|null $airings_sum_spots
 */
class RadioCampaign extends Model
{
    public const REVIEW = 'review';

    public const CHANGES = 'changes';

    public const APPROVED = 'approved';

    public const BOOKED = 'booked';

    public const REJECTED = 'rejected';

    public const STOPPED = 'stopped';

    /** Files live on the private disk and are only served through RadioAdController. */
    public const DISK = 'local';

    protected $fillable = [
        'user_id', 'radio_station_id', 'business_name', 'phone', 'website', 'package', 'weeks', 'spots_per_week',
        'voice', 'audio_path', 'script', 'starts_on', 'ends_on', 'currency', 'amount_cents', 'status', 'staff_note',
    ];

    protected $attributes = ['status' => self::REVIEW, 'web_plays' => 0];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'approved_at' => 'datetime', 'paid_at' => 'datetime', 'weeks' => 'integer', 'spots_per_week' => 'integer', 'amount_cents' => 'integer', 'web_plays' => 'integer'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<RadioStation, $this> */
    public function station(): BelongsTo
    {
        return $this->belongsTo(RadioStation::class, 'radio_station_id');
    }

    /** @return HasMany<RadioAiring, $this> */
    public function airings(): HasMany
    {
        return $this->hasMany(RadioAiring::class)->latest('aired_on');
    }

    /** @param Builder<RadioCampaign> $query */
    public function scopeOnAir(Builder $query): void
    {
        $today = now()->toDateString();
        $query->where('status', self::BOOKED)->whereNotNull('audio_path')->where('starts_on', '<=', $today)->where('ends_on', '>=', $today);
    }

    public function isOnAir(): bool
    {
        return $this->stage() === 'on_air' && $this->audio_path !== null;
    }

    /** Status plus dates: 'booked' becomes scheduled, on_air or finished. */
    public function stage(): string
    {
        if ($this->status !== self::BOOKED) {
            return $this->status;
        }
        $today = now()->toDateString();

        return match (true) {
            $today < $this->starts_on->toDateString() => 'scheduled',
            $today > $this->ends_on->toDateString() => 'finished',
            default => 'on_air',
        };
    }

    public function stageLabel(): string
    {
        return match ($this->stage()) {
            self::REVIEW => __('In review'),
            self::CHANGES => __('Changes needed'),
            self::APPROVED => __('Approved: pay to book'),
            'scheduled' => __('Scheduled'),
            'on_air' => __('On air'),
            'finished' => __('Finished'),
            self::REJECTED => __('Not approved'),
            default => __('Stopped'),
        };
    }

    public function stageColor(): string
    {
        return match ($this->stage()) {
            self::REVIEW, self::CHANGES => 'warning',
            self::APPROVED, 'scheduled' => 'info',
            'on_air' => 'success',
            self::REJECTED, self::STOPPED => 'danger',
            default => 'gray',
        };
    }

    public function canBeEdited(): bool
    {
        return in_array($this->status, [self::REVIEW, self::CHANGES], true);
    }

    public function spotsBooked(): int
    {
        return $this->weeks * $this->spots_per_week;
    }

    public function packageLabel(): string
    {
        return (string) config("funasia.billing.radio.packages.{$this->package}.label", $this->package);
    }

    public function amount(): string
    {
        return (string) Number::currency($this->amount_cents / 100, in: $this->currency);
    }
}
