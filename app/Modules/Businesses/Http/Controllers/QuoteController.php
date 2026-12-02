<?php

namespace App\Modules\Businesses\Http\Controllers;

use App\Models\User;
use App\Modules\Billing\Contracts\Credits;
use App\Modules\Businesses\Contracts\Leads;
use App\Modules\Businesses\Enums\BusinessCategory;
use App\Modules\Businesses\Models\Business;
use App\Modules\Businesses\Models\LeadUnlock;
use App\Modules\Businesses\Models\QuoteRequest;
use App\Modules\Geo\Contracts\VisitorLocation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Request a quote (members) and the leads inbox (verified business owners). */
class QuoteController
{
    /** /quotes/new?category=… */
    public function create(Request $request): View
    {
        return view('businesses::quotes.create', [
            'categories' => self::categories(),
            'selected' => $request->query('category'),
            'city' => app(VisitorLocation::class)->city(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->user($request);
        $city = app(VisitorLocation::class)->city();
        abort_if($city === null, 422, __('Set your location first.'));

        $data = $request->validate([
            'category' => ['required', Rule::in(array_keys(self::categories()))],
            'details' => ['required', 'string', 'min:20', 'max:1000'],
            'timing' => ['nullable', 'string', 'max:60'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'consent' => ['accepted'],
        ], ['consent.accepted' => __('Please agree to share your contact details with up to 3 businesses.')]);

        $key = "quote-request:{$user->id}";
        abort_if(RateLimiter::tooManyAttempts($key, 3), 429, __('You can send 3 requests a day.'));
        RateLimiter::hit($key, 86400);

        $quote = QuoteRequest::query()->create([
            ...Arr::only($data, ['category', 'details', 'timing', 'contact_phone']),
            'user_id' => $user->id,
            'city_id' => $city->id,
            'metro_id' => $city->metroId,
            'country_code' => $city->countryCode,
            'latitude' => $city->latitude,
            'longitude' => $city->longitude,
            'contact_name' => $user->name,
            'contact_email' => $user->email,
            'expires_at' => now()->addDays((int) config('funasia.billing.leads.open_days', 7)),
        ]);

        return redirect()->route('quotes.show', $quote)->with('status', __('Request sent. Up to 3 verified businesses nearby can contact you.'));
    }

    public function show(Request $request, QuoteRequest $quote): View
    {
        abort_unless($quote->user_id === $this->user($request)->id, 404);

        return view('businesses::quotes.show', [
            'quote' => $quote,
            'unlocks' => $quote->unlocks()->whereNotNull('unlocked_at')->with('business')->get(),
        ]);
    }

    /** POST /quotes/{quote}/close: the requester has what they need. */
    public function close(Request $request, QuoteRequest $quote): RedirectResponse
    {
        abort_unless($quote->user_id === $this->user($request)->id, 404);
        $quote->update(['status' => 'closed']);

        return back()->with('status', __('Request closed. No more businesses will see it.'));
    }

    /** /leads: open requests near my verified businesses, and the ones I unlocked. */
    public function leads(Request $request, Credits $credits): View
    {
        $user = $this->user($request);
        $businesses = Business::query()->visible()->where('owner_id', $user->id)->get();
        $verified = $businesses->filter(fn (Business $b) => $b->isVerified());
        $radius = (float) config('funasia.billing.leads.radius_miles', 25);

        $available = collect();
        foreach ($verified as $business) {
            QuoteRequest::query()->available()
                ->where('category', $business->category->value)
                ->where('user_id', '!=', $user->id)
                ->whereDoesntHave('unlocks', fn ($u) => $u->where('business_id', $business->id)->whereNotNull('unlocked_at'))
                ->latest()->limit(50)->get()
                ->filter(fn (QuoteRequest $q) => Business::query()->whereKey($business->id)->nearby($q->latitude, $q->longitude, $radius)->exists())
                ->each(fn (QuoteRequest $q) => $available->push(['quote' => $q, 'business' => $business]));
        }

        return view('businesses::quotes.leads', [
            'businesses' => $businesses,
            'verified' => $verified,
            'available' => $available,
            'unlocked' => LeadUnlock::query()->with(['quoteRequest', 'business'])->where('user_id', $user->id)->whereNotNull('unlocked_at')->latest('unlocked_at')->limit(50)->get(),
            'leadCredits' => $credits->balance($user->id, 'lead'),
        ]);
    }

    /** POST /leads/{quote}/unlock with a lead credit (a refund for an earlier spam lead). */
    public function unlockWithCredit(Request $request, QuoteRequest $quote, Leads $leads, Credits $credits): RedirectResponse
    {
        $user = $this->user($request);
        $unlockId = $leads->prepareUnlock($quote->id, (int) $request->input('business_id'), $user->id);
        abort_if($unlockId === null, 422, __('This request is no longer available.'));
        abort_unless($credits->spend($user->id, 'lead'), 422, __('You have no lead credits.'));
        $leads->unlock($unlockId, 'credit');

        return back()->with('status', __('Lead unlocked. Contact them soon.'));
    }

    /** POST /leads/unlocks/{unlock}/spam: a fake or abusive request; staff check and refund. */
    public function reportSpam(Request $request, LeadUnlock $unlock): RedirectResponse
    {
        abort_unless($unlock->user_id === $this->user($request)->id && $unlock->unlocked_at !== null, 404);
        $data = $request->validate(['note' => ['required', 'string', 'max:255']]);
        $unlock->update(['spam_reported_at' => now(), 'spam_note' => $data['note']]);

        return back()->with('status', __('Thanks. If our team confirms it, you get a free lead credit.'));
    }

    /** @return array<string, string> categories that take requests, with labels */
    public static function categories(): array
    {
        $options = [];
        foreach (array_keys(config('funasia.billing.leads.price')) as $value) {
            $category = BusinessCategory::tryFrom((string) $value);
            if ($category !== null) {
                $options[$category->value] = $category->label();
            }
        }

        return $options;
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
