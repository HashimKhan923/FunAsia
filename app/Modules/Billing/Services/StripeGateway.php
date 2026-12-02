<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Contracts\PaymentGateway;
use App\Modules\Billing\Models\ConnectAccount;
use App\Modules\Billing\Models\Purchase;
use App\Modules\Community\Contracts\Tickets;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Stripe Checkout over the REST API (no SDK needed). Boosts are one-off payments,
 * plans are subscriptions. Fulfilment happens in the webhook, never on the success
 * page, so a closed browser tab cannot lose a payment. Event tickets use Stripe
 * Connect: the money goes to the organiser's account, FunAsia keeps only its fee.
 */
class StripeGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'stripe';
    }

    public function isAvailable(): bool
    {
        return filled(config('funasia.billing.stripe.secret'));
    }

    public function checkoutUrl(Purchase $purchase): string
    {
        $price = [
            'currency' => strtolower($purchase->currency),
            'unit_amount' => $purchase->amount_cents,
            'product_data' => ['name' => 'FunAsia: '.$purchase->label().' – '.$purchase->subject_label],
        ];
        if ($purchase->isPlan()) {
            $price['recurring'] = ['interval' => $purchase->interval()];
        }

        $payload = [
            'mode' => $purchase->isPlan() ? 'subscription' : 'payment',
            'line_items' => [['price_data' => $price, 'quantity' => 1]],
            'customer_email' => $purchase->user?->email,
            'client_reference_id' => (string) $purchase->id,
            'metadata' => ['purchase_id' => (string) $purchase->id],
            'success_url' => route('billing.done', $purchase),
            'cancel_url' => route('billing.index'),
        ];
        if ($purchase->isPlan()) {
            $payload['subscription_data'] = ['metadata' => ['purchase_id' => (string) $purchase->id]];
        }
        if ($purchase->kind === 'ticket') {
            // Destination charge: the organiser is paid directly; FunAsia keeps the service fee.
            $order = app(Tickets::class)->pendingOrder($purchase->subject_id);
            $account = ConnectAccount::query()->where('user_id', $order['organiser_id'] ?? 0)->value('stripe_account_id');
            abort_if($order === null || $account === null, 422, __('This organiser cannot take payments yet.'));
            $payload['payment_intent_data'] = [
                'application_fee_amount' => $order['fee_cents'],
                'transfer_data' => ['destination' => $account],
                'metadata' => ['purchase_id' => (string) $purchase->id],
            ];
        } elseif (config('funasia.billing.stripe.automatic_tax')) {
            $payload['automatic_tax'] = ['enabled' => 'true'];
        }

        $session = $this->client()->post('checkout/sessions', $payload)->throw()->json();
        $purchase->update(['checkout_ref' => $session['id']]);

        return (string) $session['url'];
    }

    public function cancelSubscription(Purchase $purchase): void
    {
        if ($purchase->subscription_ref) {
            $this->client()->post("subscriptions/{$purchase->subscription_ref}", ['cancel_at_period_end' => 'true'])->throw();
        }
    }

    public function refund(Purchase $purchase): void
    {
        // The checkout session leads to the payment: directly for one-off purchases,
        // through the first invoice for subscriptions.
        $session = $this->client()->get('checkout/sessions/'.$purchase->checkout_ref)->throw()->json();
        $intent = $session['payment_intent'] ?? null;
        if ($intent === null && is_string($session['invoice'] ?? null)) {
            $intent = $this->client()->get('invoices/'.$session['invoice'])->throw()->json('payment_intent');
        }
        if (! is_string($intent) || $intent === '') {
            throw new \RuntimeException('No payment found for this purchase in Stripe.');
        }

        $refund = ['payment_intent' => $intent, 'metadata' => ['purchase_id' => (string) $purchase->id]];
        if ($purchase->kind === 'ticket') {
            // Destination charge: take the money back from the organiser and return FunAsia's fee too.
            $refund += ['reverse_transfer' => 'true', 'refund_application_fee' => 'true'];
        }
        $this->client()->post('refunds', $refund)->throw();
    }

    public function createConnectAccount(string $email, string $country): string
    {
        $account = $this->client()->post('accounts', [
            'type' => 'express',
            'country' => $country,
            'email' => $email,
            'capabilities' => ['card_payments' => ['requested' => 'true'], 'transfers' => ['requested' => 'true']],
            'business_profile' => ['product_description' => 'Community event tickets sold on FunAsia.net'],
        ])->throw()->json();

        return (string) $account['id'];
    }

    public function connectOnboardingUrl(ConnectAccount $account, string $returnUrl): string
    {
        $link = $this->client()->post('account_links', [
            'account' => $account->stripe_account_id,
            'refresh_url' => route('billing.connect'),
            'return_url' => $returnUrl,
            'type' => 'account_onboarding',
        ])->throw()->json();

        return (string) $link['url'];
    }

    public function connectChargesEnabled(ConnectAccount $account): bool
    {
        return (bool) $this->client()->get("accounts/{$account->stripe_account_id}")->throw()->json('charges_enabled');
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl('https://api.stripe.com/v1/')
            ->withToken((string) config('funasia.billing.stripe.secret'))
            ->asForm()
            ->timeout(20);
    }
}
