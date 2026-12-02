<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property string|null $phone
 * @property Carbon|null $phone_verified_at
 * @property Carbon|null $marketing_opt_in_at
 * @property Carbon|null $plus_until
 * @property string|null $referral_code
 * @property int|null $referred_by_id
 * @property Carbon|null $referral_rewarded_at
 * @property string|null $pro_plan
 * @property Carbon|null $pro_until
 * @property Carbon|null $suspended_until
 * @property Carbon|null $banned_at
 * @property string|null $moderation_note
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, MustVerifyEmail, PasskeyUser
{
    /**
     * Staff roles (spatie/laravel-permission). Everyone else is a regular member.
     *   super-admin: everything, including staff roles, site settings and the activity log
     *   admin:       moderation, directory, money (payments, sponsors, promotions), members
     *   moderator:   moderation screens only
     */
    public const ROLE_SUPER_ADMIN = 'super-admin';

    public const ROLE_ADMIN = 'admin';

    public const ROLE_MODERATOR = 'moderator';

    public const STAFF_ROLES = [self::ROLE_SUPER_ADMIN, self::ROLE_ADMIN, self::ROLE_MODERATOR];

    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /** Only staff with a verified email reach the admin panel at /admin. */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->hasVerifiedEmail() && $this->isActive() && $this->hasAnyRole(self::STAFF_ROLES);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(self::ROLE_SUPER_ADMIN);
    }

    /** Admin or super admin: money, directory and member screens. */
    public function isAdminOrAbove(): bool
    {
        return $this->hasAnyRole([self::ROLE_SUPER_ADMIN, self::ROLE_ADMIN]);
    }

    public function isStaff(): bool
    {
        return $this->hasAnyRole(self::STAFF_ROLES);
    }

    public function isBanned(): bool
    {
        return $this->banned_at !== null;
    }

    public function isSuspended(): bool
    {
        return $this->suspended_until?->isFuture() ?? false;
    }

    /** Not banned and not suspended: may sign in and use the site. */
    public function isActive(): bool
    {
        return ! $this->isBanned() && ! $this->isSuspended();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'marketing_opt_in_at' => 'datetime',
            'plus_until' => 'datetime',
            'referral_rewarded_at' => 'datetime',
            'pro_until' => 'datetime',
            'suspended_until' => 'datetime',
            'banned_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** FunAsia Plus is active (earning strategy: plans for people posting ads). */
    public function isPlus(): bool
    {
        return $this->plus_until?->isFuture() ?? false;
    }

    /** Ads a member may have live or in review at once: 5 free, 25 with Plus. */
    public function liveAdLimit(): int
    {
        return (int) config($this->isPlus() ? 'funasia.listings.plus_live_ads' : 'funasia.listings.free_live_ads');
    }

    /** Photos per ad: 10 free, 20 with Plus. */
    public function photoLimit(): int
    {
        return (int) config($this->isPlus() ? 'funasia.listings.photos.plus_max_count' : 'funasia.listings.photos.max_count');
    }

    /** The active professional pack: 'recruiter', 'landlord', 'dealer', or null. */
    public function activeProPlan(): ?string
    {
        return $this->pro_until?->isFuture() ? $this->pro_plan : null;
    }

    /** The code in this member's invite link, made on first use. */
    public function referralCode(): string
    {
        if ($this->referral_code === null) {
            do {
                $code = Str::upper(Str::random(8));
            } while (self::query()->where('referral_code', $code)->exists());
            $this->forceFill(['referral_code' => $code])->save();
        }

        return (string) $this->referral_code;
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }
}
