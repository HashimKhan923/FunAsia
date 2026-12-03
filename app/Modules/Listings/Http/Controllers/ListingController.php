<?php

namespace App\Modules\Listings\Http\Controllers;

use App\Modules\Listings\Actions\ChangeListingStatus;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Exceptions\InvalidStatusTransition;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ProProfile;
use App\Modules\Listings\Support\ListingPresenter;
use App\Modules\Listings\Support\ListingStats;
use App\Modules\Listings\Support\PostingFees;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ListingController
{
    public function __construct(private readonly ListingPresenter $presenter) {}

    /** /{metro}/{root}/{child}/{slug}-{id} */
    public function show(Request $request, string $metro, string $root, string $child, string $listing): View|RedirectResponse
    {
        $id = (int) substr($listing, (int) strrpos($listing, '-') + 1);
        $model = Listing::query()->with(['photos', 'user'])->find($id);

        // Only live listings are public; owners can preview their own drafts and pending ads.
        abort_if($model === null, 404);
        abort_unless($model->status->isPublic() || $request->user()?->can('update', $model), 404);

        // One canonical URL per listing (SEO); fix stale slugs or category paths with a redirect.
        // Compare paths only: the host can legitimately differ from APP_URL (127.0.0.1 vs localhost).
        $canonical = $this->presenter->url($model);
        if (parse_url($canonical, PHP_URL_PATH) !== '/'.$request->path()) {
            return redirect()->to($canonical, 301);
        }

        $isOwner = $request->user()?->id === $model->user_id;
        if (! $isOwner && $model->status === ListingStatus::Live) {
            ListingStats::recordView($model);
        }

        $listingCategory = $this->presenter->category($model->category_id);

        return view('listings::show', [
            'listing' => $model,
            'saved' => $request->user() !== null && DB::table('listing_saves')->where(['listing_id' => $model->id, 'user_id' => $request->user()->id])->exists(),
            'category' => $this->presenter->category($model->category_id),
            'facts' => $this->presenter->facts($model),
            'place' => $this->presenter->placeName($model),
            'isOwner' => $isOwner,
            // The poster's company, landlord or dealer page, while their pack is active.
            'proProfile' => $model->user->activeProPlan() !== null ? ProProfile::query()->where('user_id', $model->user_id)->first() : null,
            // A professional draft that still needs its posting fee (earning strategy, step 3).
            'postingFee' => $isOwner && $model->status === ListingStatus::Draft && $listingCategory !== null
                ? app(PostingFees::class)->required($model->user, $listingCategory, $model->id)
                : null,
            // "More like this": other live ads in the same subcategory, same hub first.
            'similar' => Listing::query()->live()->with('coverPhoto')
                ->where('category_id', $model->category_id)->whereKeyNot($model->id)
                ->orderByRaw('metro_id = ? DESC', [$model->metro_id])
                ->latest('published_at')->limit(4)->get(),
        ]);
    }

    /** Owner closes their own ad (sold, removed) or renews an expired one. */
    public function updateStatus(Request $request, Listing $listing, ChangeListingStatus $change): RedirectResponse
    {
        Gate::authorize('update', $listing);

        // Only an expired post (already reviewed once) can go live again this way; others must not skip review.
        $allowed = [ListingStatus::Sold->value, ListingStatus::Removed->value];
        if ($listing->status === ListingStatus::Expired) {
            $allowed[] = ListingStatus::Live->value;
        }
        $validated = $request->validate([
            'status' => ['required', Rule::in($allowed)],
        ]);
        $to = ListingStatus::from($validated['status']);

        if ($to === ListingStatus::Live) {
            $problem = $this->renewalProblem($listing);
            if ($problem !== null) {
                return redirect()->route('listings.mine')->with('status', $problem);
            }
        }

        try {
            $change->handle($listing, $to, $request->user()?->id, 'Changed by owner');
        } catch (InvalidStatusTransition) {
            return back()->with('status', __('This ad can no longer be changed.'));
        }

        return redirect()->route('listings.mine')->with('status', match ($to) {
            ListingStatus::Sold => __('Marked ":title" as sold.', ['title' => $listing->title]),
            ListingStatus::Live => __('":title" is live again.', ['title' => $listing->title]),
            default => __('Removed ":title".', ['title' => $listing->title]),
        });
    }

    /** Renewing is free, within the member's live-ad limit and free professional allowance. */
    private function renewalProblem(Listing $listing): ?string
    {
        $owner = $listing->user;
        $open = Listing::query()->where('user_id', $owner->id)->whereIn('status', [ListingStatus::Pending, ListingStatus::Live])->count();
        if ($open >= $owner->liveAdLimit()) {
            return __('You already have :count live ads, your limit. Mark one as sold or upgrade to FunAsia Plus.', ['count' => $open]);
        }
        $category = $this->presenter->category($listing->category_id);
        if ($category !== null && app(PostingFees::class)->required($owner, $category, $listing->id) !== null) {
            return __('You have used your free posts in this category. Post it again to pay for a new posting.');
        }

        return null;
    }
}
