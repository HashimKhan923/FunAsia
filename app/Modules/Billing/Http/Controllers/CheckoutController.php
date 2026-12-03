<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Models\User;
use App\Modules\Billing\Actions\Fulfil;
use App\Modules\Billing\Contracts\PaymentGateway;
use App\Modules\Billing\Contracts\Payouts;
use App\Modules\Billing\Listeners\RewardsListener;
use App\Modules\Billing\Models\Purchase;
use App\Modules\Billing\Services\Wallet;
use App\Modules\Businesses\Contracts\BusinessPlans;
use App\Modules\Businesses\Contracts\Leads;
use App\Modules\Community\Contracts\Tickets;
use App\Modules\Geo\Contracts\VisitorLocation;
use App\Modules\Listings\Contracts\ListingDirectory;
use App\Modules\Listings\Contracts\ListingPromoter;
use App\Modules\Radio\Contracts\RadioAds;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class CheckoutController
{
    /** /pricing: what boosts and plans cost, in the visitor's currency. */
    public function pricing(PaymentGateway $gateway): View
    {
        return view('billing::pricing', ['available' => $gateway->isAvailable()]);
    }

    /** /billing: my credits, Plus, invite link and purchases. */
    public function index(Request $request, Wallet $wallet): View
    {
        $user = $this->user($request);

        return view('billing::index', [
            'user' => $user,
            'credits' => $wallet->balances($user->id),
            'inviteUrl' => route('billing.referral', $user->referralCode()),
            'purchases' => Purchase::query()->where('user_id', $user->id)->where('status', '!=', Purchase::PENDING)->latest()->paginate(20),
        ]);
    }

    /** POST /billing/checkout: product + listing_id or business_id. */
    public function start(Request $request, PaymentGateway $gateway, ListingDirectory $listings, BusinessPlans $businesses): RedirectResponse
    {
        $user = $this->user($request);
        abort_unless($gateway->isAvailable(), 503, __('Payments are not switched on yet.'));

        $boosts = array_keys(config('funasia.billing.boosts'));
        $plans = array_keys(config('funasia.billing.plans'));
        $packs = array_keys(config('funasia.billing.packs'));
        $plus = array_keys(config('funasia.billing.plus'));
        $postings = array_keys(config('funasia.billing.posting'));
        $pros = array_keys(config('funasia.billing.pro'));
        // A customer lead: priced by the request's category, held for this business while it is paid.
        if ($request->input('product') === 'lead') {
            return $this->startLead($request, $gateway, $user);
        }
        // Event tickets: the order is held in the Community module; the organiser is paid through Connect.
        if ($request->input('product') === 'ticket') {
            return $this->startTicket($request, $gateway, $user);
        }

        // A voice ad the radio team has approved.
        if ($request->input('product') === 'radio') {
            return $this->startRadio($request, $gateway, $user);
        }

        $data = $request->validate([
            'product' => ['required', Rule::in([...$boosts, ...$plans, ...$packs, ...$plus, ...$postings, ...$pros])],
            'listing_id' => ['required_if:product,'.implode(',', [...$boosts, ...$postings]), 'nullable', 'integer'],
            'business_id' => ['required_if:product,'.implode(',', $plans), 'nullable', 'integer'],
        ]);
        $visitorCurrency = app(VisitorLocation::class)->city()?->countryCode === 'CA' ? 'CAD' : 'USD';
        $override = null;

        if (in_array($data['product'], $boosts, true)) {
            $listing = $listings->summary((int) $data['listing_id']);
            abort_if($listing === null || $listing->ownerId !== $user->id, 403);
            abort_unless($listing->isLive, 422, __('Only live ads can be promoted.'));
            [$kind, $type, $id, $label, $currency] = ['boost', 'listing', $listing->id, $listing->title, $listing->currency];
            // Featured costs more on job ads.
            if ($data['product'] === 'feature' && str_starts_with((string) $listing->categoryPath, 'jobs')) {
                $override = (array) config('funasia.billing.featured_job_price');
            }
        } elseif (in_array($data['product'], $postings, true)) {
            $listing = $listings->summary((int) $data['listing_id']);
            abort_if($listing === null || $listing->ownerId !== $user->id, 403);
            abort_unless($listing->isDraft && self::postingProductFor($listing->categoryPath) === $data['product'], 422, __('This ad does not need that posting fee.'));
            [$kind, $type, $id, $label, $currency] = ['posting', 'listing', $listing->id, $listing->title, $listing->currency];
        } elseif (in_array($data['product'], $pros, true)) {
            abort_if($user->activeProPlan() !== null, 422, __('You already have a pack. Cancel it from Billing to switch.'));
            [$kind, $type, $id, $label, $currency] = ['pro', 'user', $user->id, $user->name, $visitorCurrency];
        } elseif (in_array($data['product'], $plans, true)) {
            $id = (int) $data['business_id'];
            abort_unless($businesses->ownerOf($id) === $user->id, 403);
            [$kind, $type, $label, $currency] = ['plan', 'business', (string) $businesses->nameOf($id), $businesses->currencyOf($id)];
        } else {
            $kind = in_array($data['product'], $packs, true) ? 'pack' : 'membership';
            [$type, $id, $label, $currency] = ['user', $user->id, $user->name, $visitorCurrency];
        }

        $currency = in_array($currency, ['USD', 'CAD'], true) ? $currency : 'USD';
        $amount = (int) ($override[$currency] ?? config('funasia.billing.'.Purchase::KIND_GROUPS[$kind].".{$data['product']}.price.{$currency}"));
        if ($kind === 'membership' && self::isStudent($user->email)) {
            $amount = (int) round($amount * (100 - (int) config('funasia.billing.student_discount_percent', 50)) / 100);
        }

        $purchase = Purchase::query()->create([
            'user_id' => $user->id,
            'kind' => $kind,
            'product' => $data['product'],
            'subject_type' => $type,
            'subject_id' => $id,
            'subject_label' => mb_substr($label, 0, 200),
            'amount_cents' => $amount,
            'currency' => $currency,
            'provider' => $gateway->name(),
        ]);

        try {
            return redirect()->away($gateway->checkoutUrl($purchase));
        } catch (Throwable $e) {
            Log::error('Checkout failed', ['purchase' => $purchase->id, 'error' => $e->getMessage()]);
            $purchase->update(['status' => Purchase::FAILED]);

            return back()->with('status', __('We could not open the payment page. Please try again in a minute.'));
        }
    }

    private function startLead(Request $request, PaymentGateway $gateway, User $user): RedirectResponse
    {
        $data = $request->validate(['quote_request_id' => ['required', 'integer'], 'business_id' => ['required', 'integer']]);
        $leads = app(Leads::class);
        $unlockId = $leads->prepareUnlock((int) $data['quote_request_id'], (int) $data['business_id'], $user->id);
        $pending = $unlockId !== null ? $leads->pendingUnlock($unlockId) : null;
        abort_if($pending === null || $pending['owner_id'] !== $user->id, 422, __('This request is no longer available.'));

        $purchase = Purchase::query()->create([
            'user_id' => $user->id, 'kind' => 'lead', 'product' => 'lead',
            'subject_type' => 'lead_unlock', 'subject_id' => $unlockId, 'subject_label' => mb_substr($pending['label'], 0, 200),
            'amount_cents' => $pending['price_cents'], 'currency' => $pending['currency'], 'provider' => $gateway->name(),
        ]);

        return $this->toGateway($gateway, $purchase);
    }

    private function startTicket(Request $request, PaymentGateway $gateway, User $user): RedirectResponse
    {
        $data = $request->validate(['order_id' => ['required', 'integer']]);
        $order = app(Tickets::class)->pendingOrder((int) $data['order_id']);
        abort_if($order === null || $order['buyer_id'] !== $user->id, 404);
        abort_unless(app(Payouts::class)->isReady($order['organiser_id']), 422, __('This organiser cannot take payments yet.'));

        $purchase = Purchase::query()->create([
            'user_id' => $user->id, 'kind' => 'ticket', 'product' => 'ticket',
            'subject_type' => 'ticket_order', 'subject_id' => (int) $data['order_id'], 'subject_label' => mb_substr($order['label'], 0, 200),
            'amount_cents' => $order['total_cents'], 'currency' => $order['currency'], 'provider' => $gateway->name(),
        ]);

        return $this->toGateway($gateway, $purchase);
    }

    private function startRadio(Request $request, PaymentGateway $gateway, User $user): RedirectResponse
    {
        $data = $request->validate(['campaign_id' => ['required', 'integer']]);
        $ad = app(RadioAds::class)->awaitingPayment((int) $data['campaign_id']);
        abort_if($ad === null || $ad['owner_id'] !== $user->id, 404);

        return $this->toGateway($gateway, Purchase::query()->create([
            'user_id' => $user->id, 'kind' => 'radio', 'product' => $ad['package'],
            'subject_type' => 'radio_ad', 'subject_id' => (int) $data['campaign_id'], 'subject_label' => $ad['label'],
            'amount_cents' => $ad['amount_cents'], 'currency' => $ad['currency'], 'provider' => $gateway->name(),
        ]));
    }

    private function toGateway(PaymentGateway $gateway, Purchase $purchase): RedirectResponse
    {
        try {
            return redirect()->away($gateway->checkoutUrl($purchase));
        } catch (Throwable $e) {
            Log::error('Checkout failed', ['purchase' => $purchase->id, 'error' => $e->getMessage()]);
            $purchase->update(['status' => Purchase::FAILED]);

            return back()->with('status', __('We could not open the payment page. Please try again in a minute.'));
        }
    }

    /** The professional posting product for a category path ('jobs/shift-gig' → 'job_post'), if any. */
    public static function postingProductFor(?string $categoryPath): ?string
    {
        foreach (config('funasia.billing.posting', []) as $product => $rule) {
            foreach ($rule['paths'] as $path) {
                if ($categoryPath === $path || str_starts_with((string) $categoryPath, $path.'/')) {
                    return (string) $product;
                }
            }
        }

        return null;
    }

    /** A school email gets the student price for FunAsia Plus. */
    public static function isStudent(string $email): bool
    {
        $domain = strtolower((string) substr(strrchr($email, '@') ?: '', 1));

        foreach (config('funasia.billing.student_domains', []) as $school) {
            if ($domain === ltrim($school, '.') || str_ends_with($domain, str_starts_with($school, '.') ? $school : '.'.$school)) {
                return true;
            }
        }

        return false;
    }

    /** /plus: what FunAsia Plus gives, with prices in the visitor's currency. */
    public function plus(Request $request, PaymentGateway $gateway): View
    {
        $user = $request->user();

        return view('billing::plus', [
            'available' => $gateway->isAvailable(),
            'currency' => app(VisitorLocation::class)->city()?->countryCode === 'CA' ? 'CAD' : 'USD',
            'student' => $user instanceof User && self::isStudent($user->email),
            'member' => $user instanceof User && $user->isPlus() ? $user : null,
        ]);
    }

    /** /packs: Recruiter, Landlord and Dealer packs, and per-post fees. */
    public function pro(Request $request, PaymentGateway $gateway): View
    {
        $user = $request->user();

        return view('billing::pro', [
            'available' => $gateway->isAvailable(),
            'currency' => app(VisitorLocation::class)->city()?->countryCode === 'CA' ? 'CAD' : 'USD',
            'active' => $user instanceof User ? $user->activeProPlan() : null,
        ]);
    }

    /** POST /billing/credits/use: spend a credit (bump, highlight or Featured week) on one of my live ads. */
    public function useCredit(Request $request, Wallet $wallet, ListingDirectory $listings): RedirectResponse
    {
        $user = $this->user($request);
        $boosts = array_keys(config('funasia.billing.boosts'));
        $data = $request->validate([
            'product' => ['required', Rule::in([...$boosts, ...array_keys(config('funasia.billing.posting'))])],
            'listing_id' => ['required', 'integer'],
        ]);

        $listing = $listings->summary((int) $data['listing_id']);
        abort_if($listing === null || $listing->ownerId !== $user->id, 403);

        // A posting credit publishes a professional post waiting as a draft.
        if (! in_array($data['product'], $boosts, true)) {
            abort_unless($listing->isDraft && self::postingProductFor($listing->categoryPath) === $data['product'], 422, __('This ad does not need that posting credit.'));
            if (! $wallet->spend($user->id, $data['product'])) {
                return back()->with('status', __('You have no credits of that kind left.'));
            }
            app(ListingPromoter::class)->submitPaidDraft($listing->id);

            return back()->with('status', __('Thanks! Your ad will appear once it has been reviewed.'));
        }

        abort_unless($listing->isLive, 422, __('Only live ads can be promoted.'));
        $product = (string) $data['product'];

        if (! $wallet->spend($user->id, $product)) {
            return back()->with('status', __('You have no credits of that kind left.'));
        }
        // Resolved here: ListingDirectory and ListingPromoter are one class, and method injection skips a second instance of it.
        app(ListingPromoter::class)->promote($listing->id, $product, (int) config("funasia.billing.boosts.{$product}.days", 0));

        return back()->with('status', __(':product is now active on your ad.', ['product' => __(config("funasia.billing.boosts.{$data['product']}.label"))]));
    }

    /** /r/{code}: an invite link. Remembers who invited, then goes to sign-up. */
    public function referral(Request $request, string $code): RedirectResponse
    {
        if (User::query()->where('referral_code', strtoupper($code))->exists()) {
            $request->session()->put(RewardsListener::SESSION_KEY, strtoupper($code));
        }

        return redirect()->route($request->user() ? 'home' : 'register');
    }

    /** Back from Stripe. The webhook does the work; this page just says thanks. */
    public function done(Request $request, Purchase $purchase): View
    {
        abort_unless($purchase->user_id === $this->user($request)->id, 404);

        return view('billing::done', ['purchase' => $purchase]);
    }

    /** Stop a plan renewing; it stays active until the end of the paid month. */
    public function cancel(Request $request, Purchase $purchase, PaymentGateway $gateway): RedirectResponse
    {
        abort_unless($purchase->user_id === $this->user($request)->id && $purchase->isPlan() && $purchase->status === Purchase::PAID, 404);

        $gateway->cancelSubscription($purchase);
        $purchase->update(['canceled_at' => now()]);

        return back()->with('status', __('Your plan will not renew. It stays active until :date.', ['date' => $purchase->renews_at?->isoFormat('LL')]));
    }

    /** Test checkout page (local and tests only; see TestGateway). */
    public function testPage(Request $request, Purchase $purchase, PaymentGateway $gateway): View
    {
        abort_unless($gateway->name() === 'test' && $purchase->user_id === $this->user($request)->id, 404);

        return view('billing::test-checkout', ['purchase' => $purchase]);
    }

    public function testPay(Request $request, Purchase $purchase, PaymentGateway $gateway, Fulfil $fulfil): RedirectResponse
    {
        abort_unless($gateway->name() === 'test' && $purchase->user_id === $this->user($request)->id && $purchase->status === Purchase::PENDING, 404);

        $fulfil->paid($purchase, $purchase->isPlan() ? 'test_sub_'.$purchase->id : null);

        return redirect()->route('billing.done', $purchase);
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
