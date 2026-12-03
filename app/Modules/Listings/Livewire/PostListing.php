<?php

namespace App\Modules\Listings\Livewire;

use App\Models\User;
use App\Modules\Billing\Contracts\Credits;
use App\Modules\Geo\Contracts\GeoDirectory;
use App\Modules\Geo\Contracts\VisitorLocation;
use App\Modules\Geo\Data\CityData;
use App\Modules\Listings\Actions\ChangeListingStatus;
use App\Modules\Listings\Actions\CreateListing;
use App\Modules\Listings\Actions\StoreListingPhotos;
use App\Modules\Listings\Actions\UpdateListing;
use App\Modules\Listings\Data\NewListingData;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingPhoto;
use App\Modules\Listings\Support\ListingPresenter;
use App\Modules\Listings\Support\PostingFees;
use App\Modules\Taxonomy\Contracts\CategorySchema;
use App\Modules\Taxonomy\Data\AttributeData;
use App\Modules\Taxonomy\Data\CategoryData;
use App\Modules\Taxonomy\Enums\AttributeType;
use App\Modules\Taxonomy\Enums\ListingType;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * "Post an ad": photos, then details, then review (master plan, section 6).
 *
 * Computed properties (see the #[Computed] methods below):
 *
 * @property-read list<CategoryData> $roots
 * @property-read list<CategoryData> $subcategories
 * @property-read CategoryData|null $category
 * @property-read list<AttributeData> $fields
 * @property-read list<CityData> $cityResults
 * @property-read CityData|null $city
 * @property-read bool $hasPrice
 * @property-read Listing|null $editing
 * @property-read Collection<int, ListingPhoto> $currentPhotos
 */
#[Title('Post an ad')]
class PostListing extends Component
{
    use WithFileUploads;

    public const STEPS = [1 => 'Photos', 2 => 'Details', 3 => 'Review'];

    public int $step = 1;

    /** Set when the owner edits an existing post. */
    #[Locked]
    public ?int $listingId = null;

    /** @var list<int> saved photos the owner took out while editing */
    public array $removedPhotos = [];

    /** @var array<int, TemporaryUploadedFile> */
    public array $photos = [];

    public ?int $rootCategoryId = null;

    public ?int $categoryId = null;

    public string $title = '';

    public string $description = '';

    public string $price = '';

    /** Any city in the US or Canada; starts as the visitor's own place. */
    public ?int $cityId = null;

    /** Type-ahead text for changing the city. */
    public string $citySearch = '';

    /** @var array<string, mixed> */
    public array $details = [];

    public function mount(VisitorLocation $location, ?Listing $listing = null): void
    {
        $this->cityId = $location->city()?->id;

        if ($listing?->exists) {
            $this->startEditing($listing);

            return;
        }

        // /post?type=jobs opens with the category chosen.
        foreach ($this->roots as $root) {
            if ($root->path === request()->query('type')) {
                $this->rootCategoryId = $root->id;
            }
        }
    }

    private function startEditing(Listing $listing): void
    {
        Gate::authorize('update', $listing);
        abort_unless(in_array($listing->status, UpdateListing::EDITABLE, true), 404);

        $this->listingId = $listing->id;
        $this->categoryId = $listing->category_id;
        $this->rootCategoryId = $this->category()?->parentId;
        $this->title = $listing->title;
        $this->description = (string) $listing->description;
        $this->price = $listing->price_cents === null ? '' : rtrim(rtrim(number_format($listing->price_cents / 100, 2, '.', ''), '0'), '.');
        $this->cityId = $listing->city_id;
        $this->details = $listing->details ?? [];
    }

    #[Computed]
    public function editing(): ?Listing
    {
        return $this->listingId ? Listing::query()->where('user_id', auth()->id())->find($this->listingId) : null;
    }

    /** @return Collection<int, ListingPhoto> */
    #[Computed]
    public function currentPhotos(): Collection
    {
        return $this->editing?->photos()->whereNotIn('id', $this->removedPhotos)->get() ?? new Collection;
    }

    public function removeCurrentPhoto(int $id): void
    {
        $this->removedPhotos[] = $id;
        unset($this->currentPhotos);
    }

    // ---- Options for the form ------------------------------------------------

    /** @return list<CategoryData> */
    #[Computed]
    public function roots(): array
    {
        return app(CategorySchema::class)->roots();
    }

    /** @return list<CategoryData> */
    #[Computed]
    public function subcategories(): array
    {
        return $this->rootCategoryId ? app(CategorySchema::class)->children($this->rootCategoryId) : [];
    }

    #[Computed]
    public function category(): ?CategoryData
    {
        return $this->categoryId ? app(CategorySchema::class)->category($this->categoryId) : null;
    }

    /** @return list<AttributeData> */
    #[Computed]
    public function fields(): array
    {
        return $this->categoryId ? app(CategorySchema::class)->attributesFor($this->categoryId) : [];
    }

    /** @return list<CityData> */
    #[Computed]
    public function cityResults(): array
    {
        return mb_strlen(trim($this->citySearch)) >= 2 ? app(GeoDirectory::class)->searchCities($this->citySearch, 6) : [];
    }

    #[Computed]
    public function city(): ?CityData
    {
        return $this->cityId ? app(GeoDirectory::class)->city($this->cityId) : null;
    }

    public function selectCity(int $id): void
    {
        if (app(GeoDirectory::class)->city($id) !== null) {
            $this->cityId = $id;
            $this->citySearch = '';
            unset($this->city);
        }
    }

    /** Jobs show pay in their own fields; everything else has a price. */
    #[Computed]
    public function hasPrice(): bool
    {
        return $this->category?->listingType !== ListingType::Job;
    }

    // ---- Reactions -----------------------------------------------------------

    public function updatedRootCategoryId(): void
    {
        $this->categoryId = null;
        $this->details = [];
    }

    public function updatedCategoryId(): void
    {
        $this->details = [];
    }

    public function updatedPhotos(): void
    {
        $this->validate($this->photoRules());
    }

    public function removePhoto(int $index): void
    {
        unset($this->photos[$index]);
        $this->photos = array_values($this->photos);
    }

    // ---- Navigation ----------------------------------------------------------

    public function next(): void
    {
        $this->validate($this->step === 1 ? $this->photoRules() : $this->detailRules());
        $this->step = min($this->step + 1, 3);
    }

    public function back(): void
    {
        $this->step = max($this->step - 1, 1);
    }

    public function goTo(int $step): void
    {
        // Only backwards; going forward always passes validation in next().
        if ($step >= 1 && $step < $this->step) {
            $this->step = $step;
        }
    }

    // ---- Submit --------------------------------------------------------------

    public function submit(
        CreateListing $create,
        StoreListingPhotos $storePhotos,
        ChangeListingStatus $changeStatus,
        ListingPresenter $presenter,
    ): void {
        $this->validate([...$this->photoRules(), ...$this->detailRules()]);

        $user = auth()->user();
        abort_if($user === null, 403);

        if ($this->listingId !== null) {
            $this->saveEdit($storePhotos, $presenter);

            return;
        }

        // Free members keep 5 ads live or in review at once; FunAsia Plus raises it to 25.
        $open = Listing::query()->where('user_id', $user->id)->whereIn('status', [ListingStatus::Pending, ListingStatus::Live])->count();
        if ($open >= $user->liveAdLimit()) {
            throw ValidationException::withMessages([
                'title' => $user->isPlus()
                    ? __('You have :count live ads, the most a Plus member can have. Mark one as sold or remove one to post another.', ['count' => $open])
                    : __('You have :count live ads, the free limit. Upgrade to FunAsia Plus for up to :plus, or mark one as sold.', ['count' => $open, 'plus' => config('funasia.listings.plus_live_ads')]),
            ]);
        }

        $limiterKey = 'post-listing:'.$user->id;
        if (RateLimiter::tooManyAttempts($limiterKey, config('funasia.listings.daily_limit'))) {
            throw ValidationException::withMessages([
                'title' => __('You have reached today\'s posting limit. Please try again tomorrow.'),
            ]);
        }

        $listing = DB::transaction(function () use ($create, $storePhotos, $changeStatus, $user) {
            $listing = $create->handle(new NewListingData(
                userId: $user->id,
                categoryId: (int) $this->categoryId,
                cityId: (int) $this->cityId,
                title: $this->title,
                description: $this->description,
                details: $this->normalisedDetails(),
                priceCents: $this->hasPrice && $this->price !== '' ? (int) round((float) $this->price * 100) : null,
            ));

            $storePhotos->handle($listing, array_values($this->photos));

            // Professional categories beyond the free allowance: a posting credit, or the ad waits as a draft until paid.
            $category = $this->category();
            $fee = $category ? app(PostingFees::class)->required($user, $category, $listing->id) : null;
            if ($fee !== null && ! app(Credits::class)->spend($user->id, $fee)) {
                return $listing;
            }

            $changeStatus->handle($listing, ListingStatus::Pending, $user->id, 'Submitted by owner');

            if (config('funasia.listings.auto_publish')) {
                $changeStatus->handle($listing, ListingStatus::Live, null, 'Auto-approved (LISTINGS_AUTO_PUBLISH)');
            }

            return $listing;
        });

        RateLimiter::hit($limiterKey, 24 * 60 * 60);

        session()->flash('status', match ($listing->status) {
            ListingStatus::Live => __('Your ad is live.'),
            ListingStatus::Draft => __('Your ad is saved. Publish it below to send it for review.'),
            default => __('Thanks! Your ad will appear once it has been reviewed.'),
        });
        session()->flash('celebrate', $listing->status !== ListingStatus::Draft);

        // A full page load, so the ad page plays its entrance and the confetti.
        $this->redirect($presenter->url($listing));
    }

    private function saveEdit(StoreListingPhotos $storePhotos, ListingPresenter $presenter): void
    {
        $listing = $this->editing;
        abort_if($listing === null || ! in_array($listing->status, UpdateListing::EDITABLE, true), 404);
        if ($listing->category_id !== $this->categoryId) {
            throw ValidationException::withMessages(['categoryId' => __('The category cannot be changed. Post a new ad instead.')]);
        }

        DB::transaction(function () use ($listing, $storePhotos) {
            $update = app(UpdateListing::class);
            $update->handle(
                $listing,
                $this->title,
                $this->description,
                $this->hasPrice && $this->price !== '' ? (int) round((float) $this->price * 100) : null,
                (int) $this->cityId,
                $this->normalisedDetails(),
                array_map('intval', $this->removedPhotos),
            );
            $storePhotos->handle($listing, array_values($this->photos));
            $update->resubmit($listing, $listing->user_id);
        });

        session()->flash('status', match ($listing->status) {
            ListingStatus::Live => __('Your changes are live.'),
            ListingStatus::Draft => __('Your changes are saved.'),
            default => __('Saved. Your ad will be back once our team has checked the changes.'),
        });
        $this->redirect($presenter->url($listing));
    }

    public function render(): View
    {
        return view('listings::livewire.post-listing');
    }

    // ---- Rules ---------------------------------------------------------------

    /** @return array<string, list<mixed>> */
    private function photoRules(): array
    {
        $photos = config('funasia.listings.photos');
        $max = auth()->user() instanceof User ? auth()->user()->photoLimit() : $photos['max_count'];

        return [
            'photos' => ['array', 'max:'.$max],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.$photos['max_upload_kb']],
        ];
    }

    /** @return array<string, list<mixed>> */
    private function detailRules(): array
    {
        $rules = [
            'rootCategoryId' => ['required', 'integer', Rule::in(array_map(fn (CategoryData $c) => $c->id, $this->roots))],
            'categoryId' => ['required', 'integer', Rule::in(array_map(fn (CategoryData $c) => $c->id, $this->subcategories))],
            'title' => ['required', 'string', 'min:5', 'max:120'],
            'description' => ['required', 'string', 'min:20', 'max:5000'],
            'price' => $this->hasPrice ? ['nullable', 'numeric', 'min:0', 'max:100000000'] : ['nullable'],
            'cityId' => ['required', 'integer', function (string $attribute, mixed $value, Closure $fail) {
                if (! is_numeric($value) || app(GeoDirectory::class)->city((int) $value) === null) {
                    $fail(__('Choose a city in the US or Canada.'));
                }
            }],
        ];

        if ($this->categoryId !== null && in_array($this->categoryId, array_map(fn (CategoryData $c) => $c->id, $this->subcategories), true)) {
            $rules = [...$rules, ...app(CategorySchema::class)->rulesFor($this->categoryId, 'details')];
        }

        return $rules;
    }

    /**
     * Form inputs arrive as strings; store numbers as numbers and drop empty values.
     *
     * @return array<string, mixed>
     */
    private function normalisedDetails(): array
    {
        $clean = [];

        foreach ($this->fields as $field) {
            $value = $this->details[$field->key] ?? null;

            if ($field->type === AttributeType::Boolean) {
                $clean[$field->key] = (bool) $value;

                continue;
            }

            if ($value === null || $value === '' || $value === []) {
                continue;
            }

            $clean[$field->key] = $field->type === AttributeType::Number && is_numeric($value)
                ? $value + 0
                : $value;
        }

        return $clean;
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        $names = [
            'rootCategoryId' => __('category'),
            'categoryId' => __('subcategory'),
            'cityId' => __('city'),
            'photos.*' => __('photo'),
        ];

        foreach ($this->fields as $field) {
            $names["details.{$field->key}"] = mb_strtolower($field->label);
        }

        return $names;
    }
}
