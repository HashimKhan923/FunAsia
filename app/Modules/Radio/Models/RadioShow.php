<?php

namespace App\Modules\Radio\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A programme in the weekly schedule.
 *
 * @property list<int|string> $days ISO weekdays, 1 = Monday
 */
class RadioShow extends Model
{
    public const DAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

    protected $fillable = ['radio_station_id', 'title', 'host', 'days', 'starts_at', 'ends_at', 'timezone', 'description', 'is_active'];

    protected function casts(): array
    {
        return ['days' => 'array', 'is_active' => 'boolean'];
    }

    /** @return BelongsTo<RadioStation, $this> */
    public function station(): BelongsTo
    {
        return $this->belongsTo(RadioStation::class, 'radio_station_id');
    }

    public function airsOn(int $weekday): bool
    {
        return in_array($weekday, array_map('intval', $this->days), true);
    }

    /** On air now? A show may run past midnight (22:00–02:00). */
    public function isOnAir(): bool
    {
        $now = now($this->timezone);
        $time = $now->format('H:i');
        if ($this->starts_at < $this->ends_at) {
            return $this->airsOn($now->dayOfWeekIso) && $time >= $this->starts_at && $time < $this->ends_at;
        }

        return ($this->airsOn($now->dayOfWeekIso) && $time >= $this->starts_at)
            || ($this->airsOn($now->copy()->subDay()->dayOfWeekIso) && $time < $this->ends_at);
    }
}
