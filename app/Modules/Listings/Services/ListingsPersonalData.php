<?php

namespace App\Modules\Listings\Services;

use App\Models\User;
use App\Modules\Listings\Models\Listing;
use App\Support\Privacy\PersonalDataSource;

class ListingsPersonalData implements PersonalDataSource
{
    public function section(): string
    {
        return 'ads';
    }

    public function export(User $user): array
    {
        return Listing::query()->withTrashed()->with('photos')->where('user_id', $user->id)->orderBy('id')->get()
            ->map(fn (Listing $l) => [
                'id' => $l->id,
                'title' => $l->title,
                'description' => $l->description,
                'price' => $l->formattedPrice(),
                'details' => $l->details,
                'status' => $l->status->value,
                'country' => $l->country_code,
                'published_at' => $l->published_at?->toIso8601String(),
                'created_at' => $l->created_at?->toIso8601String(),
                'deleted_at' => $l->deleted_at?->toIso8601String(),
                'photos' => $l->photos->map(fn ($p) => $p->url())->values()->all(),
            ])->values()->all();
    }
}
