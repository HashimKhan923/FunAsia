<?php

namespace App\Modules\Businesses\Http\Controllers;

use App\Models\User;
use App\Modules\Businesses\Enums\BusinessCategory;
use App\Modules\Businesses\Models\Business;
use App\Modules\Businesses\Models\BusinessClaim;
use App\Modules\Businesses\Support\Languages;
use App\Modules\Geo\Contracts\GeoDirectory;
use App\Modules\Geo\Contracts\VisitorLocation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BusinessController
{
    /** /businesses: the directory near the visitor (or everywhere), with filters. */
    public function index(Request $request, VisitorLocation $location): View
    {
        $filters = $request->validate([
            'category' => ['nullable', Rule::enum(BusinessCategory::class)],
            'language' => ['nullable', Rule::in(array_keys(Languages::ALL))],
            'verified' => ['nullable', 'boolean'],
            'q' => ['nullable', 'string', 'max:80'],
        ]);

        $city = $location->city();
        $radius = max($location->radiusMiles(), 25);

        $query = Business::query()->visible()
            ->when($filters['category'] ?? null, fn (Builder $q, string $c) => $q->where('category', $c))
            ->when($filters['language'] ?? null, fn (Builder $q, string $l) => $q->whereJsonContains('languages', $l))
            ->when($filters['verified'] ?? false, fn (Builder $q) => $q->whereNotNull('verified_at'))
            ->when($filters['q'] ?? null, fn (Builder $q, string $term) => $q->where(fn (Builder $w) => $w
                ->where('name', 'like', '%'.addcslashes($term, '%_\\').'%')
                ->orWhere('description', 'like', '%'.addcslashes($term, '%_\\').'%')));

        if ($city !== null) {
            // Verified places first, then the closest.
            $query->nearby($city->latitude, $city->longitude, $radius);
        }
        // Premium (paid, labelled "Featured") first, then verified, then closest / A–Z.
        $query->orderByRaw("(plan = 'premium' AND plan_until > ?) DESC", [now()])->orderByRaw('verified_at IS NULL');
        $city !== null ? $query->orderBy('distance_miles') : $query->orderBy('name');

        return view('businesses::index', [
            'businesses' => $query->paginate(24)->withQueryString(),
            'filters' => $filters,
            'city' => $city,
            'radius' => $radius,
        ]);
    }

    /** /my/business: the member's own pages and claims still being checked. */
    public function mine(Request $request): View
    {
        $userId = $request->user()?->id;

        return view('businesses::mine', [
            'businesses' => Business::query()->where('owner_id', $userId)->orderBy('name')->get(),
            'claims' => BusinessClaim::query()->where('user_id', $userId)->where('status', BusinessClaim::PENDING)->with('business')->get(),
        ]);
    }

    /** /businesses/{slug}-{id} */
    public function show(Request $request, string $business): View|RedirectResponse
    {
        $model = Business::query()->findOrFail((int) Str::afterLast($business, '-'));
        abort_if($model->is_hidden && $request->user()?->id !== $model->owner_id, 404);

        if ($business !== $model->slug.'-'.$model->id) {
            return redirect()->to($model->url(), 301);
        }

        if ($request->user()?->id !== $model->owner_id) {
            $model->recordView();
        }

        $myClaim = $request->user()
            ? $model->claims()->where('user_id', $request->user()->id)->latest('id')->first()
            : null;

        return view('businesses::show', ['business' => $model, 'myClaim' => $myClaim]);
    }

    public function create(): View
    {
        return view('businesses::form', ['business' => new Business(['languages' => ['english']])]);
    }

    public function store(Request $request, GeoDirectory $geo): RedirectResponse
    {
        $user = $this->user($request);
        $key = "business-create:{$user->id}";
        abort_if(RateLimiter::tooManyAttempts($key, 3), 429, __('You can add up to 3 businesses a day.'));

        $data = $this->validated($request, $geo);
        RateLimiter::hit($key, 86400);

        unset($data['offer']); // offers come with Pro and Premium
        $business = Business::query()->create([...$data, 'owner_id' => $user->id, 'claimed_at' => now(), 'source' => 'owner']);

        return redirect()->to($business->url())->with('status', __('Your business is listed. Our team will verify it soon.'));
    }

    public function edit(Request $request, Business $business): View
    {
        abort_unless($this->user($request)->id === $business->owner_id, 403);

        return view('businesses::form', ['business' => $business]);
    }

    public function update(Request $request, Business $business, GeoDirectory $geo): RedirectResponse
    {
        abort_unless($this->user($request)->id === $business->owner_id, 403);

        $data = $this->validated($request, $geo);
        if ($business->activePlan() === 'free') {
            unset($data['offer']);
        }
        $business->update($data);

        return redirect()->to($business->url())->with('status', __('Saved.'));
    }

    /** "Claim this business" on a place seeded from OpenStreetMap or added by someone else. */
    public function claim(Request $request, Business $business): RedirectResponse
    {
        $user = $this->user($request);
        abort_if($business->isClaimed(), 422, __('This business already has an owner.'));

        $data = $request->validate([
            'role' => ['required', 'string', 'max:80'],
            'evidence' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        BusinessClaim::query()->updateOrCreate(
            ['business_id' => $business->id, 'user_id' => $user->id],
            [...$data, 'status' => BusinessClaim::PENDING, 'note' => null, 'reviewed_by' => null, 'reviewed_at' => null],
        );

        return back()->with('status', __('Thanks! Our team will check your claim, usually within a day.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, GeoDirectory $geo): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'category' => ['required', Rule::enum(BusinessCategory::class)],
            'description' => ['nullable', 'string', 'max:3000'],
            'phone' => ['nullable', 'string', 'max:30'],
            'website' => ['nullable', 'url:https,http', 'max:300'],
            'address' => ['nullable', 'string', 'max:300'],
            'hours' => ['nullable', 'string', 'max:300'],
            'languages' => ['nullable', 'array'],
            'languages.*' => [Rule::in(array_keys(Languages::ALL))],
            'city_id' => ['required', 'integer'],
            'offer' => ['nullable', 'string', 'max:160'],
        ]);

        $city = $geo->city((int) $data['city_id']);
        abort_if($city === null, 422, __('Choose a city in the US or Canada.'));

        return [
            ...$data,
            'slug' => Str::limit(Str::slug($data['name']), 150, '') ?: 'business',
            'languages' => array_values($data['languages'] ?? []),
            'metro_id' => $city->metroId,
            'country_code' => $city->countryCode,
            'latitude' => $city->latitude,
            'longitude' => $city->longitude,
        ];
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
