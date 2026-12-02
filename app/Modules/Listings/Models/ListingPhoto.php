<?php

namespace App\Modules\Listings\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ListingPhoto extends Model
{
    protected $fillable = ['listing_id', 'disk', 'path', 'thumb_path', 'width', 'height', 'sort_order'];

    protected static function booted(): void
    {
        // Remove the files with the record.
        static::deleted(function (ListingPhoto $photo) {
            Storage::disk($photo->disk)->delete([$photo->path, $photo->thumb_path]);
        });
    }

    /** @return BelongsTo<Listing, $this> */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function url(): string
    {
        return Storage::disk($this->disk)->url($this->path);
    }

    public function thumbUrl(): string
    {
        return Storage::disk($this->disk)->url($this->thumb_path);
    }
}
