<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Models\User;
use App\Modules\Billing\Contracts\PaymentGateway;
use App\Modules\Billing\Contracts\Payouts;
use App\Modules\Billing\Models\ConnectAccount;
use App\Modules\Geo\Contracts\VisitorLocation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** "Get paid for tickets": an organiser's Stripe Connect Express account. */
class ConnectController implements Payouts
{
    public function isReady(int $userId): bool
    {
        return ConnectAccount::query()->where('user_id', $userId)->where('charges_enabled', true)->exists();
    }

    public function onboardingUrl(): string
    {
        return route('billing.connect');
    }

    /** GET /billing/connect: create the account if needed, then Stripe's onboarding form. */
    public function start(Request $request, PaymentGateway $gateway): RedirectResponse
    {
        $user = $this->user($request);
        abort_unless($gateway->isAvailable(), 503, __('Payments are not switched on yet.'));

        $account = ConnectAccount::query()->firstWhere('user_id', $user->id);
        if ($account === null) {
            $country = app(VisitorLocation::class)->city()?->countryCode === 'CA' ? 'CA' : 'US';
            $account = ConnectAccount::query()->create([
                'user_id' => $user->id,
                'stripe_account_id' => $gateway->createConnectAccount($user->email, $country),
                'country' => $country,
            ]);
        }

        return redirect()->away($gateway->connectOnboardingUrl($account, route('billing.connect.return')));
    }

    /** GET /billing/connect/return: back from Stripe; record whether payments are on. */
    public function back(Request $request, PaymentGateway $gateway): RedirectResponse
    {
        $account = ConnectAccount::query()->firstWhere('user_id', $this->user($request)->id);
        abort_if($account === null, 404);

        $account->update(['charges_enabled' => $gateway->connectChargesEnabled($account)]);

        return redirect()->route('tickets.organiser')->with('status', $account->charges_enabled
            ? __('You can now sell tickets. Money goes straight to your account.')
            : __('Stripe needs a few more details before you can sell tickets.'));
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
