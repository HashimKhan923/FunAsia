<?php

namespace App\Modules\Radio\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A programme in the weekly schedule.
 *
 * @property list<int|string> $days ISO weekdays, 1 = Monday
 */
class RadioShow extends Model
{
    public const DAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

    protected $fillable = ['radio_station_id', 'title', 'host', 'photo_path', 'days', 'starts_at', 'ends_at', 'timezone', 'description', 'is_active'];

    protected function casts(): array
    {
        return ['days' => 'array', 'is_active' => 'boolean'];
    }

    /** @return BelongsTo<RadioStation, $this> */
    public function station(): BelongsTo
    {
        return $this->belongsTo(RadioStation::class, 'radio_station_id');
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    /** "Mon–Fri", "Sat" or "Mon, Wed". */
    public function daysLabel(): string
    {
        $days = array_map('intval', $this->days);
        sort($days);
        $names = array_map(fn (int $d) => now()->startOfWeek()->addDays($d - 1)->isoFormat('ddd'), $days);

        return count($days) > 2 && end($days) - $days[0] === count($days) - 1
            ? $names[0].'–'.end($names)
            : implode(', ', $names);
    }

    public function timeLabel(): string
    {
        return date('g:i A', (int) strtotime($this->starts_at)).' – '.date('g:i A', (int) strtotime($this->ends_at));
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
