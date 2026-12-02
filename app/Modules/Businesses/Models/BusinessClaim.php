<?php

namespace App\Modules\Businesses\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessClaim extends Model
{
    public const PENDING = 'pending';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    protected $fillable = ['business_id', 'user_id', 'role', 'evidence', 'status', 'note', 'reviewed_by', 'reviewed_at'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    /** @return BelongsTo<Business, $this> */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Approving makes the claimant the owner; any other pending claims on the business are closed. */
    public function approve(User $moderator, ?string $note = null): void
    {
        $this->business->forceFill(['owner_id' => $this->user_id, 'claimed_at' => now()])->save();
        $this->update(['status' => self::APPROVED, 'note' => $note, 'reviewed_by' => $moderator->id, 'reviewed_at' => now()]);

        self::query()
            ->where('business_id', $this->business_id)
            ->whereKeyNot($this->id)
            ->where('status', self::PENDING)
            ->update(['status' => self::REJECTED, 'note' => __('Another claim was approved.'), 'reviewed_by' => $moderator->id, 'reviewed_at' => now()]);
    }

    public function reject(User $moderator, ?string $note = null): void
    {
        $this->update(['status' => self::REJECTED, 'note' => $note, 'reviewed_by' => $moderator->id, 'reviewed_at' => now()]);
    }
}
