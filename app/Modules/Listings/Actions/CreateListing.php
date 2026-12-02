<?php

namespace App\Modules\Listings\Actions;

use App\Modules\Geo\Contracts\GeoDirectory;
use App\Modules\Listings\Data\NewListingData;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\HighVolumeSeller;
use App\Modules\Listings\Models\Listing;
use App\Modules\Taxonomy\Contracts\CategorySchema;
use App\Modules\Taxonomy\Enums\ListingType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Creates a listing as a draft after validating it against its category's schema.
 */
class CreateListing
{
    public function __construct(
        private readonly CategorySchema $categories,
        private readonly GeoDirectory $geo,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(NewListingData $data): Listing
    {
        $category = $this->categories->category($data->categoryId);
        if ($category === null || ! $category->acceptsListings()) {
            throw ValidationException::withMessages(['category_id' => __('Choose a category to post in.')]);
        }

        // INFORM Consumers Act: flagged high-volume sellers are verified before selling more new goods.
        if ($category->listingType === ListingType::Goods && ($data->details['condition'] ?? null) === 'new' && HighVolumeSeller::mustVerify($data->userId)) {
            throw ValidationException::withMessages(['category_id' => __('You sell a lot of new items, so US law asks us to verify you as a high-volume seller first. Please email :email.', ['email' => config('funasia.legal.email')])]);
        }

        // Any city in the US or Canada; its metro hub (if any), country and currency follow.
        $city = $this->geo->city($data->cityId);
        if ($city === null) {
            throw ValidationException::withMessages(['city_id' => __('Choose a city in the US or Canada.')]);
        }

        $hasExactPoint = $data->latitude !== null && $data->longitude !== null;

        $validated = Validator::make([
            'title' => $data->title,
            'description' => $data->description,
            'price_cents' => $data->priceCents,
            'latitude' => $data->latitude,
            'longitude' => $data->longitude,
            'details' => $data->details,
        ], [
            'title' => ['required', 'string', 'min:5', 'max:120'],
            'description' => ['required', 'string', 'min:20', 'max:5000'],
            'price_cents' => ['nullable', 'integer', 'min:0', 'max:10000000000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            ...$this->categories->rulesFor($category->id, 'details'),
        ])->validate();

        // Without an exact point, the city centre stands in.
        $latitude = $hasExactPoint ? $data->latitude : $city->latitude;
        $longitude = $hasExactPoint ? $data->longitude : $city->longitude;

        return DB::transaction(function () use ($data, $category, $city, $validated, $latitude, $longitude, $hasExactPoint) {
            $listing = new Listing([
                'user_id' => $data->userId,
                'category_id' => $category->id,
                'type' => $category->listingType,
                'title' => trim($validated['title']),
                'slug' => Str::limit(Str::slug($validated['title']), 120, ''),
                'description' => trim($validated['description']),
                'price_cents' => $validated['price_cents'] ?? null,
                'currency' => $city->currency(),
                'country_code' => $city->countryCode,
                'details' => array_filter($validated['details'] ?? [], fn ($value) => $value !== null),
                'metro_id' => $city->metroId,
                'city_id' => $city->id,
                'latitude' => $latitude,
                'longitude' => $longitude,
                // Personal sellers and housing show an approximate area only (master plan, section 8).
                'show_exact_location' => $hasExactPoint && ! $category->listingType->hidesExactLocation(),
            ]);
            $listing->status = ListingStatus::Draft;
            $listing->save();

            $listing->statusChanges()->create([
                'from_status' => null,
                'to_status' => ListingStatus::Draft,
                'user_id' => $data->userId,
            ]);

            return $listing;
        });
    }
}
