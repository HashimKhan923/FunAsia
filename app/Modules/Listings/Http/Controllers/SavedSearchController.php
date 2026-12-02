<?php

namespace App\Modules\Listings\Http\Controllers;

use App\Models\User;
use App\Modules\Geo\Contracts\GeoDirectory;
use App\Modules\Geo\Contracts\VisitorLocation;
use App\Modules\Listings\Models\SavedSearch;
use App\Modules\Listings\Support\BrowseScope;
use App\Modules\Taxonomy\Contracts\CategorySchema;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class SavedSearchController
{
    /** /alerts */
    public function index(Request $request): View
    {
        return view('listings::alerts', [
            'searches' => SavedSearch::query()->where('user_id', $this->user($request)->id)->latest()->get(),
        ]);
    }

    /** POST /alerts from a browse page: scope + category path + the current filters. */
    public function store(Request $request, GeoDirectory $geo, CategorySchema $categories): RedirectResponse
    {
        $user = $this->user($request);
        $data = $request->validate([
            'scope' => ['required', 'string', 'max:40'],
            'category' => ['nullable', 'string', 'max:120'],
            'params' => ['nullable', 'array'],
            'params.*' => ['nullable', 'string', 'max:120'],
        ]);

        if (SavedSearch::query()->where('user_id', $user->id)->count() >= SavedSearch::LIMIT) {
            return back()->with('status', __('You have :count alerts already. Remove one to add another.', ['count' => SavedSearch::LIMIT]));
        }

        $location = app(VisitorLocation::class);
        $city = $location->city();
        $near = $data['scope'] === BrowseScope::NEAR_ME && $city !== null;
        $scope = BrowseScope::forSavedSearch($data['scope'], $near ? $city->latitude : null, $near ? $city->longitude : null, $near ? $location->radiusMiles() : null, $geo);
        abort_if($scope === null, 404);

        $category = isset($data['category']) ? $categories->categoryByPath($data['category']) : null;
        abort_if(isset($data['category']) && $category === null, 404);

        // Keep only the filters the browse page understands; drop paging and sorting.
        $params = array_filter(Arr::except($data['params'] ?? [], ['page', 'sort']), fn ($v) => $v !== null && $v !== '');
        $label = trim(implode(' · ', array_filter([
            isset($params['q']) ? '“'.$params['q'].'”' : null,
            $category ? __($category->name) : __('All ads'),
            $scope->name,
        ])));

        SavedSearch::query()->create([
            'user_id' => $user->id,
            'label' => mb_substr($label, 0, 160),
            'scope' => $scope->slug,
            'category_path' => $category?->path,
            'params' => $params ?: null,
            'latitude' => $near ? $city->latitude : null,
            'longitude' => $near ? $city->longitude : null,
            'radius_miles' => $near ? $location->radiusMiles() : null,
            'checked_until' => now(),
        ]);

        return back()->with('status', __('Alert saved. We will email you new matches once a day.'));
    }

    public function toggle(Request $request, SavedSearch $savedSearch): RedirectResponse
    {
        abort_unless($savedSearch->user_id === $this->user($request)->id, 404);
        $savedSearch->update(['paused_at' => $savedSearch->paused_at ? null : now(), 'checked_until' => now()]);

        return back();
    }

    public function destroy(Request $request, SavedSearch $savedSearch): RedirectResponse
    {
        abort_unless($savedSearch->user_id === $this->user($request)->id, 404);
        $savedSearch->delete();

        return back()->with('status', __('Alert removed.'));
    }

    /** Signed link in every alert email (CAN-SPAM / CASL one-click unsubscribe). */
    public function unsubscribe(SavedSearch $savedSearch): View
    {
        $savedSearch->update(['paused_at' => now()]);

        return view('listings::alert-unsubscribed', ['search' => $savedSearch]);
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
