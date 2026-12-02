<?php

namespace App\Modules\Trust\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * @property CarbonInterface $expires_at
 * @property CarbonInterface|null $verified_at
 */
class PhoneVerification extends Model
{
    public const MAX_ATTEMPTS = 5;

    protected $fillable = ['user_id', 'phone', 'code_hash', 'attempts', 'expires_at', 'verified_at'];

    protected $hidden = ['code_hash'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }

    public function isUsable(): bool
    {
        return $this->verified_at === null && $this->expires_at->isFuture() && $this->attempts < self::MAX_ATTEMPTS;
    }
}
