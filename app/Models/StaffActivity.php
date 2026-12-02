<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One thing a staff member did in the admin panel. Records field names, never values,
 * so the log itself holds no personal data beyond who acted.
 *
 * @property list<string>|null $fields
 */
class StaffActivity extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'subject_type', 'subject_id', 'summary', 'fields', 'ip'];

    protected function casts(): array
    {
        return ['fields' => 'array', 'created_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Log an action by the signed-in staff member.
     *
     * @param  list<string>|null  $fields
     */
    public static function record(string $action, string $summary, ?Model $subject = null, ?array $fields = null): void
    {
        self::query()->create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'summary' => mb_substr($summary, 0, 300),
            'fields' => $fields,
            'ip' => request()->ip(),
        ]);
    }
}
