<?php

namespace App\Modules\Radio\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/** One of FunAsia's own stations. The stream must be https (browsers block plain http audio). */
class RadioStation extends Model
{
    protected $fillable = ['name', 'stream', 'logo_path', 'genre', 'description', 'sort', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort' => 'integer'];
    }

    /** @return HasMany<RadioShow, $this> */
    public function shows(): HasMany
    {
        return $this->hasMany(RadioShow::class);
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }
}
