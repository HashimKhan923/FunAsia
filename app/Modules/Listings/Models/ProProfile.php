<?php

namespace App\Modules\Listings\Models;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A company, landlord or dealer page. Public only while the owner's pack is active.
 *
 * @property CarbonInterface|null $verified_at
 */
class ProProfile extends Model
{
    protected $fillable = ['user_id', 'name', 'slug', 'about', 'website', 'phone', 'logo_path', 'verified_at'];

    protected function casts(): array
    {
        return ['verified_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isPublic(): bool
    {
        return $this->user?->activeProPlan() !== null;
    }

    public function url(): string
    {
        return route('pro.show', $this->slug);
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }

    /** "Company page", "Landlord page" or "Dealer page". */
    public function kindLabel(): string
    {
        return __(config('funasia.billing.pro.'.($this->user->pro_plan ?? 'recruiter').'.page', 'Business page'));
    }
}
