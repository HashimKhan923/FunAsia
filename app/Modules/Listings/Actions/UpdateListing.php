<?php

namespace App\Modules\Listings\Actions;

use App\Modules\Geo\Contracts\GeoDirectory;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\HighVolumeSeller;
use App\Modules\Listings\Models\Listing;
use App\Modules\Taxonomy\Enums\ListingType;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The owner corrects a post. The category never changes (posting fees depend on it), and a
 * live post goes back to review so nothing unseen reaches the public.
 */
class UpdateListing
{
    /** Posts an owner may edit. Expired ones are renewed first. */
    public const EDITABLE = [ListingStatus::Draft, ListingStatus::Pending, ListingStatus::Live];

    public function __construct(
        private readonly GeoDirectory $geo,
        private readonly ChangeListingStatus $changeStatus,
    ) {}

    /**
     * @param  array<string, mixed>  $details  already validated against the category
     * @param  list<int>  $removePhotoIds
     */
    public function handle(Listing $listing, string $title, string $description, ?int $priceCents, int $cityId, array $details, array $removePhotoIds): Listing
    {
        $city = $this->geo->city($cityId);
        if ($city === null) {
            throw ValidationException::withMessages(['cityId' => __('Choose a city in the US or Canada.')]);
        }
        if ($listing->type === ListingType::Goods && ($details['condition'] ?? null) === 'new' && HighVolumeSeller::mustVerify($listing->user_id)) {
            throw ValidationException::withMessages(['title' => __('You sell a lot of new items, so US law asks us to verify you as a high-volume seller first. Please email :email.', ['email' => config('funasia.legal.email')])]);
        }

        $listing->fill([
            'title' => trim($title),
            'slug' => Str::limit(Str::slug($title), 120, ''),
            'description' => trim($description),
            'price_cents' => $priceCents,
            'details' => $details,
        ]);
        if ($city->id !== $listing->city_id) {
            $listing->fill([
                'city_id' => $city->id, 'metro_id' => $city->metroId, 'country_code' => $city->countryCode, 'currency' => $city->currency(),
                'latitude' => $city->latitude, 'longitude' => $city->longitude, 'show_exact_location' => false,
            ]);
        }
        $listing->save();

        foreach ($listing->photos()->whereIn('id', $removePhotoIds)->get() as $photo) {
            Storage::disk($photo->disk)->delete([$photo->path, $photo->thumb_path]);
            $photo->delete();
        }

        return $listing;
    }

    /** Back to review (a pending post is screened again with its new text and photos). */
    public function resubmit(Listing $listing, int $ownerId): void
    {
        if ($listing->status === ListingStatus::Draft) {
            return; // published from the post's own page
        }
        if ($listing->status === ListingStatus::Pending) {
            $this->changeStatus->handle($listing, ListingStatus::Draft, $ownerId, 'Edited by owner');
        }
        $this->changeStatus->handle($listing, ListingStatus::Pending, $ownerId, 'Edited by owner');
        if (config('funasia.listings.auto_publish')) {
            $this->changeStatus->handle($listing, ListingStatus::Live, null, 'Auto-approved (LISTINGS_AUTO_PUBLISH)');
        }
    }
}
